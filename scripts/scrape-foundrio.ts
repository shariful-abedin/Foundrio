/**
 * Scrapes the public pages of https://foundrio-bd.com/ (Foundrio Design &
 * Consultant) into resources/data/foundrio.json and downloads the images it
 * references into public/images/foundrio/.
 *
 *   npm run scrape                      # incremental: already-downloaded images are kept
 *   npm run scrape -- --refresh-images  # download every image again
 *
 * Only public pages on foundrio-bd.com are requested — never the staff portal
 * at managements.foundrio-bd.com or anything behind a login. Requests are made
 * one at a time with a pause in between.
 *
 * Fields the site does not publish are written as null. Nothing is invented.
 * Future projects are not published on the site at all; they are maintained by
 * hand in resources/data/future-projects.json.
 */
import { existsSync } from 'node:fs';
import { mkdir, readFile, readdir, stat, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { setTimeout as sleep } from 'node:timers/promises';
import { fileURLToPath } from 'node:url';
import * as cheerio from 'cheerio';
import type { Cheerio, CheerioAPI } from 'cheerio';
import type { AnyNode } from 'domhandler';

type Nodes = Cheerio<AnyNode>;

// ---------------------------------------------------------------------------
// Data model (mirrors the @phpstan-type shapes in app/Support/FoundrioData.php)
// ---------------------------------------------------------------------------

type ServiceGroup = 'Design' | 'Development' | 'Engineering';

interface ImageAsset {
    /** Path relative to public/, e.g. "images/foundrio/2026/02/9-2-1024x723.jpg". */
    src: string;
    width: number;
    height: number;
    /** Every downloaded size of this image, smallest first. */
    srcset: { src: string; width: number }[];
    /** The URL the image was downloaded from. */
    remoteUrl: string;
}

interface Company {
    name: string;
    address: string | null;
    phone: string | null;
    phoneInternational: string | null;
    emails: string[];
    facebookUrl: string | null;
    mapUrl: string | null;
    sourceUrl: string;
    scrapedAt: string;
}

interface TeamMember {
    id: string;
    name: string;
    role: string | null;
    photo: ImageAsset | null;
    /** Not published on the public site; the UI falls back to the company contact. */
    email: string | null;
    phone: string | null;
    location: string | null;
    sourceUrl: string;
    scrapedAt: string;
}

interface ProjectCategory {
    slug: string;
    label: string;
}

interface ProjectFact {
    label: string;
    value: string;
}

interface CompletedProject {
    /** WordPress post ID — stable across re-scrapes. */
    id: number;
    title: string;
    /** URL-safe slug used by this application's routes. */
    slug: string;
    /** Slug used on foundrio-bd.com (may be numeric or contain Bengali characters). */
    sourceSlug: string;
    /** Primary category slug (the first one the site lists). */
    category: string | null;
    categories: ProjectCategory[];
    image: ImageAsset | null;
    gallery: ImageAsset[];
    description: string | null;
    location: string | null;
    year: string | null;
    client: string | null;
    area: string | null;
    siteArea: string | null;
    storeys: string | null;
    projectType: string | null;
    /** Every label/value pair exactly as published on the detail page. */
    facts: ProjectFact[];
    status: 'completed';
    sourceUrl: string;
    scrapedAt: string;
}

interface Service {
    id: string;
    title: string;
    description: string | null;
    group: ServiceGroup;
    sourceUrl: string;
    scrapedAt: string;
}

interface ServiceGroupSummary {
    group: ServiceGroup;
    title: string | null;
    summary: string | null;
    sourceUrl: string;
}

interface Stat {
    value: number;
    suffix: string;
    label: string;
    sourceUrl: string;
    scrapedAt: string;
}

interface Dataset {
    meta: { source: string; scrapedAt: string; generator: string };
    company: Company;
    teamMembers: TeamMember[];
    projectCategories: ProjectCategory[];
    completedProjects: CompletedProject[];
    serviceGroups: ServiceGroupSummary[];
    services: Service[];
    stats: Stat[];
}

// ---------------------------------------------------------------------------
// Configuration
// ---------------------------------------------------------------------------

const ORIGIN = 'https://foundrio-bd.com';
const ALLOWED_HOST = 'foundrio-bd.com';
const USER_AGENT = 'FoundrioSiteSync/1.0 (+https://foundrio-bd.com/; official website data sync)';
const PAGE_DELAY_MS = 1000;
const IMAGE_DELAY_MS = 250;
const MAX_LISTING_PAGES = 50;
/** Responsive candidates outside this range are skipped (300px thumbs, 4K+ originals). */
const MIN_IMAGE_WIDTH = 600;
const MAX_IMAGE_WIDTH = 1600;

const SERVICE_PAGES: { group: ServiceGroup; url: string }[] = [
    { group: 'Design', url: `${ORIGIN}/services/` },
    { group: 'Development', url: `${ORIGIN}/Service-Developments/` },
    { group: 'Engineering', url: `${ORIGIN}/geotech-environment-transportation/` },
];

type FactField = 'location' | 'year' | 'client' | 'area' | 'siteArea' | 'storeys' | 'projectType';

/** Maps the labels used in project "facts" blocks onto normalised fields. */
const FACT_FIELDS: Record<string, FactField> = {
    'project location': 'location',
    location: 'location',
    'project year': 'year',
    year: 'year',
    'project client': 'client',
    client: 'client',
    'project area': 'area',
    area: 'area',
    'built area': 'area',
    'floor area': 'area',
    'site area': 'siteArea',
    'land area': 'siteArea',
    'project story': 'storeys',
    'project storey': 'storeys',
    story: 'storeys',
    storey: 'storeys',
    floors: 'storeys',
    'project type': 'projectType',
    type: 'projectType',
};

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const DATA_FILE = path.join(ROOT, 'resources/data/foundrio.json');
const IMAGE_ROOT = path.join(ROOT, 'public/images/foundrio');
const PUBLIC_ROOT = path.join(ROOT, 'public');

const refreshImages = process.argv.includes('--refresh-images');
const scrapedAt = new Date().toISOString();
const warnings: string[] = [];

// ---------------------------------------------------------------------------
// HTTP
// ---------------------------------------------------------------------------

let lastRequestAt = 0;

function assertAllowed(url: string): URL {
    const parsed = new URL(url, ORIGIN);

    if (parsed.protocol !== 'https:' || parsed.hostname !== ALLOWED_HOST) {
        throw new Error(`Refusing to request ${parsed.href}: only public pages on ${ALLOWED_HOST} are scraped.`);
    }

    return parsed;
}

async function request(url: string, delayMs: number): Promise<Response> {
    const target = assertAllowed(url);

    for (let attempt = 1; ; attempt++) {
        const wait = lastRequestAt + delayMs - Date.now();

        if (wait > 0) {
            await sleep(wait);
        }

        lastRequestAt = Date.now();
        let response: Response | null = null;

        try {
            response = await fetch(target, {
                headers: { 'User-Agent': USER_AGENT },
                redirect: 'follow',
                signal: AbortSignal.timeout(30_000),
            });
        } catch (error) {
            // Network failure or timeout: retry below.
            if (attempt >= 3) {
                throw error;
            }
        }

        if (response !== null) {
            assertAllowed(response.url);

            if (response.ok) {
                return response;
            }

            // Client errors will not fix themselves; only server errors are retried.
            if (response.status < 500 || attempt >= 3) {
                throw new Error(`HTTP ${response.status} for ${target.href}`);
            }
        }

        await sleep(2000 * attempt);
    }
}

async function fetchPage(url: string): Promise<CheerioAPI> {
    console.log(`  GET ${url}`);
    const response = await request(url, PAGE_DELAY_MS);

    return cheerio.load(await response.text());
}

// ---------------------------------------------------------------------------
// Text helpers
// ---------------------------------------------------------------------------

function clean(text: string | undefined | null): string {
    return (text ?? '').replace(/ /g, ' ').replace(/\s+/g, ' ').trim();
}

function nullable(text: string | undefined | null): string | null {
    const value = clean(text);

    return value === '' ? null : value;
}

function slugify(text: string): string {
    return text
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/&/g, ' and ')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function uniqueSlug(base: string, used: Set<string>): string {
    let slug = base;

    for (let suffix = 2; used.has(slug); suffix++) {
        slug = `${base}-${suffix}`;
    }

    used.add(slug);

    return slug;
}

/** Real image URL of an <img>, ignoring the inline-SVG lazy-load placeholders. */
function imageSource(img: Nodes): string | null {
    for (const attribute of ['data-src', 'data-lazy-src', 'src']) {
        const value = img.attr(attribute);

        if (value && /^https?:\/\//.test(value)) {
            return value;
        }
    }

    return null;
}

function parseSrcset(value: string | undefined): { url: string; width: number }[] {
    return (value ?? '')
        .split(',')
        .map((candidate) => candidate.trim().split(/\s+/))
        .filter(([url, descriptor]) => url && /^\d+w$/.test(descriptor ?? ''))
        .map(([url, descriptor]) => ({ url, width: parseInt(descriptor, 10) }));
}

// ---------------------------------------------------------------------------
// Images
// ---------------------------------------------------------------------------

/** Reads pixel dimensions from a PNG, JPEG, GIF or WebP header. */
function imageSize(buffer: Buffer): { width: number; height: number } | null {
    if (buffer.length >= 24 && buffer.readUInt32BE(0) === 0x89504e47) {
        return { width: buffer.readUInt32BE(16), height: buffer.readUInt32BE(20) };
    }

    if (buffer.length >= 10 && buffer.toString('ascii', 0, 3) === 'GIF') {
        return { width: buffer.readUInt16LE(6), height: buffer.readUInt16LE(8) };
    }

    if (buffer.length >= 30 && buffer.toString('ascii', 0, 4) === 'RIFF' && buffer.toString('ascii', 8, 12) === 'WEBP') {
        const chunk = buffer.toString('ascii', 12, 16);

        if (chunk === 'VP8X') {
            return { width: 1 + buffer.readUIntLE(24, 3), height: 1 + buffer.readUIntLE(27, 3) };
        }

        if (chunk === 'VP8L') {
            const bits = buffer.readUInt32LE(21);

            return { width: (bits & 0x3fff) + 1, height: ((bits >> 14) & 0x3fff) + 1 };
        }

        if (chunk === 'VP8 ') {
            return { width: buffer.readUInt16LE(26) & 0x3fff, height: buffer.readUInt16LE(28) & 0x3fff };
        }
    }

    if (buffer.length >= 4 && buffer[0] === 0xff && buffer[1] === 0xd8) {
        let offset = 2;

        while (offset + 9 < buffer.length) {
            if (buffer[offset] !== 0xff) {
                offset++;
                continue;
            }

            const marker = buffer[offset + 1];
            const length = buffer.readUInt16BE(offset + 2);
            const isStartOfFrame = marker >= 0xc0 && marker <= 0xcf && ![0xc4, 0xc8, 0xcc].includes(marker);

            if (isStartOfFrame) {
                return { width: buffer.readUInt16BE(offset + 7), height: buffer.readUInt16BE(offset + 5) };
            }

            offset += 2 + length;
        }
    }

    return null;
}

/**
 * Local path for a remote upload, keeping the original file name and the
 * WordPress year/month folders (the same name, e.g. "1-1.jpg", is reused
 * across months).
 */
function localPathFor(remoteUrl: string): string {
    const { pathname } = assertAllowed(remoteUrl);
    const relative = decodeURIComponent(pathname.replace(/^\/wp-content\/uploads\//, ''));
    const safe = relative
        .split('/')
        .map((segment) => segment.replace(/[^A-Za-z0-9._-]+/g, '-'))
        .join('/');

    return path.posix.join('images/foundrio', safe);
}

interface DownloadedFile {
    remoteUrl: string;
    src: string;
    width: number;
    height: number;
}

const downloaded = new Map<string, DownloadedFile | null>();

async function download(remoteUrl: string): Promise<DownloadedFile | null> {
    if (downloaded.has(remoteUrl)) {
        return downloaded.get(remoteUrl) ?? null;
    }

    const src = localPathFor(remoteUrl);
    const target = path.join(PUBLIC_ROOT, src);
    let result: DownloadedFile | null = null;

    try {
        let buffer: Buffer;

        if (!refreshImages && existsSync(target) && (await stat(target)).size > 0) {
            buffer = await readFile(target);
        } else {
            const response = await request(remoteUrl, IMAGE_DELAY_MS);
            const type = response.headers.get('content-type') ?? '';

            if (!type.startsWith('image/')) {
                throw new Error(`unexpected content type "${type}"`);
            }

            buffer = Buffer.from(await response.arrayBuffer());
            await mkdir(path.dirname(target), { recursive: true });
            await writeFile(target, buffer);
            console.log(`    ↓ ${src} (${Math.round(buffer.length / 1024)} KB)`);
        }

        const size = imageSize(buffer);

        if (size === null) {
            throw new Error('could not read image dimensions');
        }

        result = { remoteUrl, src, ...size };
    } catch (error) {
        warnings.push(`Image skipped: ${remoteUrl} (${(error as Error).message})`);
    }

    downloaded.set(remoteUrl, result);

    return result;
}

/**
 * Downloads the responsive sizes WordPress already publishes for an image
 * (within MIN/MAX_IMAGE_WIDTH) so pages can serve a srcset without
 * re-encoding anything.
 */
async function downloadImage(primaryUrl: string | null, srcset?: string): Promise<ImageAsset | null> {
    if (primaryUrl === null) {
        return null;
    }

    const candidates = parseSrcset(srcset);
    let chosen = candidates.filter(({ width }) => width >= MIN_IMAGE_WIDTH && width <= MAX_IMAGE_WIDTH);

    if (chosen.length === 0 && candidates.length > 0) {
        const withinMax = candidates.filter(({ width }) => width <= MAX_IMAGE_WIDTH);
        const fallback = withinMax.length > 0
            ? withinMax.reduce((a, b) => (b.width > a.width ? b : a))
            : candidates.reduce((a, b) => (b.width < a.width ? b : a));
        chosen = [fallback];
    }

    const urls = chosen.length > 0 ? [...new Set(chosen.map(({ url }) => url))] : [primaryUrl];
    const files: DownloadedFile[] = [];

    // One at a time, to stay polite to the origin server.
    for (const url of urls) {
        const file = await download(url);

        if (file !== null) {
            files.push(file);
        }
    }

    if (files.length === 0) {
        return null;
    }

    files.sort((a, b) => a.width - b.width);
    const largest = files[files.length - 1];

    return {
        src: largest.src,
        width: largest.width,
        height: largest.height,
        srcset: files.map(({ src, width }) => ({ src, width })),
        remoteUrl: largest.remoteUrl,
    };
}

// ---------------------------------------------------------------------------
// Scrapers
// ---------------------------------------------------------------------------

async function scrapeCompany(): Promise<Company> {
    console.log('\nCompany contact');
    const sourceUrl = `${ORIGIN}/contact/`;
    const $ = await fetchPage(sourceUrl);

    const mapLink = $('a[href*="maps.app.goo.gl"], a[href*="google.com/maps"]').first();
    const phoneHref = $('a[href^="tel:"]').first().attr('href')?.replace(/^tel:/, '') ?? null;
    const phone = phoneHref ? phoneHref.replace(/[^\d+]/g, '') : null;

    const emails = new Set<string>();
    $('a[href^="mailto:"]').each((_, element) => {
        emails.add(($(element).attr('href') ?? '').replace(/^mailto:/, '').split('?')[0].toLowerCase());
    });
    for (const match of $('body').text().matchAll(/[A-Za-z0-9._%+-]+@foundrio-bd\.com/g)) {
        emails.add(match[0].toLowerCase());
    }

    // The general enquiries inbox is the one the contact page asks visitors to write to.
    const ordered = [...emails].filter(Boolean).sort((a, b) => Number(b.startsWith('info@')) - Number(a.startsWith('info@')));

    return {
        name: 'Foundrio Design & Consultant',
        address: nullable(mapLink.text()),
        phone,
        phoneInternational: phone ? phone.replace(/^0/, '+880') : null,
        emails: ordered,
        facebookUrl: $('a[href*="facebook.com/"]').first().attr('href') ?? null,
        mapUrl: mapLink.attr('href') ?? null,
        sourceUrl,
        scrapedAt,
    };
}

async function scrapeTeam(): Promise<TeamMember[]> {
    console.log('\nTeam members');
    const sourceUrl = `${ORIGIN}/team-member/`;
    const $ = await fetchPage(sourceUrl);
    const used = new Set<string>();
    const members: TeamMember[] = [];

    for (const element of $('.lqd-tm').toArray()) {
        const card = $(element);
        const name = clean(card.find('.lqd-tm-name').first().text());

        if (name === '') {
            continue;
        }

        const img = card.find('.lqd-tm-img img').first();

        members.push({
            id: uniqueSlug(slugify(name), used),
            name,
            role: nullable(card.find('.lqd-tm-position').first().text()),
            photo: await downloadImage(imageSource(img), img.attr('data-srcset') ?? img.attr('srcset')),
            email: null,
            phone: null,
            location: null,
            sourceUrl,
            scrapedAt,
        });
    }

    return members;
}

interface ListingEntry {
    id: number;
    title: string;
    sourceSlug: string;
    sourceUrl: string;
    categories: ProjectCategory[];
    imageUrl: string | null;
    imageSrcset: string | undefined;
}

async function scrapeProjectListing(): Promise<{ categories: ProjectCategory[]; entries: ListingEntry[] }> {
    console.log('\nProject listing');
    const categories: ProjectCategory[] = [];
    const entries = new Map<number, ListingEntry>();
    let next: string | null = `${ORIGIN}/projects/`;

    for (let page = 1; next !== null && page <= MAX_LISTING_PAGES; page++) {
        const $ = await fetchPage(next);

        if (page === 1) {
            $('.filter-list li[data-filter]').each((_, element) => {
                const filter = $(element).attr('data-filter') ?? '';

                if (filter.startsWith('.')) {
                    categories.push({ slug: filter.slice(1), label: clean($(element).text()) });
                }
            });
        }

        $('article.lqd-pf-item').each((_, element) => {
            const article = $(element);
            const id = parseInt((article.attr('id') ?? '').replace('post-', ''), 10);
            const link = article.find('a.lqd-pf-overlay-link').attr('href') ?? '';
            const img = article.find('.lqd-pf-img img').first();

            if (!Number.isFinite(id) || link === '' || entries.has(id)) {
                return;
            }

            entries.set(id, {
                id,
                title: clean(article.find('.lqd-pf-title').first().text()),
                sourceSlug: decodeURIComponent(link.replace(/\/$/, '').split('/').pop() ?? ''),
                sourceUrl: link,
                categories: article.find('.lqd-pf-cat a').toArray().map((anchor) => ({
                    slug: ($(anchor).attr('href') ?? '').replace(/\/$/, '').split('/').pop() ?? '',
                    label: clean($(anchor).text()),
                })),
                imageUrl: imageSource(img),
                imageSrcset: img.attr('data-srcset') ?? img.attr('srcset'),
            });
        });

        // "Load more" points at the next page until the site reports "All items loaded".
        const more = $('a.ld-ajax-loadmore[href]').attr('href') ?? null;
        next = more !== null && more !== next ? more : null;
    }

    if (next !== null) {
        warnings.push(`Stopped after ${MAX_LISTING_PAGES} listing pages; more may exist.`);
    }

    return { categories, entries: [...entries.values()] };
}

/** Dashes the site uses for "not available", optionally followed by a unit, e.g. "–" or "—- sqft.". */
function isPlaceholderValue(value: string): boolean {
    return /^[\s\-–—.]*(sq\.?\s?ft\.?|sft\.?|katha)?[\s\-–—.]*$/i.test(value);
}

/**
 * Parses the facts block on a project page. The site uses two layouts:
 *   <strong>Project Location</strong> <p>Bashundhara</p>               (stacked)
 *   <strong>Project Area      Project Location</strong> <p>1400 sqft.     Bashundhara</p>   (two columns)
 */
function parseFacts($: CheerioAPI, container: Nodes, title: string): { facts: ProjectFact[]; text: string[] } {
    const facts: ProjectFact[] = [];
    const text: string[] = [];
    const lines: { text: string; isLabel: boolean }[] = [];

    container.find('p').each((_, element) => {
        const paragraph = $(element);
        const raw = paragraph.clone().children('p').remove().end().text().replace(/ /g, ' ');
        const value = raw.trim();

        if (value === '') {
            return;
        }

        const strong = clean(paragraph.find('strong, b').first().text());
        lines.push({ text: value, isLabel: strong !== '' && strong === clean(value) });
    });

    for (let index = 0; index < lines.length; index++) {
        const line = lines[index];

        if (!line.isLabel) {
            text.push(clean(line.text));
            continue;
        }

        const labels = line.text.split(/\s{2,}/).map(clean).filter(Boolean);
        const valueLine = lines[index + 1] && !lines[index + 1].isLabel ? lines[index + 1] : null;

        if (valueLine === null) {
            continue;
        }

        index++;
        const values = labels.length === 1 ? [clean(valueLine.text)] : valueLine.text.split(/\s{2,}/).map(clean).filter(Boolean);

        if (values.length === labels.length) {
            labels.forEach((label, position) => {
                if (!isPlaceholderValue(values[position])) {
                    facts.push({ label, value: values[position] });
                }
            });
        } else {
            warnings.push(`${title}: could not pair "${labels.join(' / ')}" with "${clean(valueLine.text)}"; stored as one fact.`);
            facts.push({ label: labels.join(' / '), value: clean(valueLine.text) });
        }
    }

    return { facts, text };
}

async function scrapeProject(entry: ListingEntry, used: Set<string>): Promise<CompletedProject> {
    const $ = await fetchPage(entry.sourceUrl);
    const main = $('.elementor-location-single').first();
    const scope = main.length > 0 ? main : $('body');

    const facts: ProjectFact[] = [];
    const description: string[] = [];

    scope.find('.elementor-widget-hub_fancy_heading .ld-fancy-heading, .elementor-widget-text-editor .elementor-widget-container').each((_, element) => {
        const block = $(element);

        if (block.find('h1, h2, h3, h4, h5, h6').length > 0) {
            return;
        }

        const parsed = parseFacts($, block, entry.title);
        facts.push(...parsed.facts);
        description.push(...parsed.text);
    });

    const normalised: Partial<Record<FactField, string>> = {};

    for (const { label, value } of facts) {
        const field = FACT_FIELDS[label.toLowerCase().replace(/[:\s]+$/, '').trim()];

        if (field && normalised[field] === undefined) {
            normalised[field] = value;
        }
    }

    const galleryUrls = [...new Set(scope.find('.swiper-slide-image, .elementor-image-gallery img').toArray()
        .map((img) => imageSource($(img)))
        .filter((url): url is string => url !== null))];

    const gallery: ImageAsset[] = [];

    for (const url of galleryUrls) {
        const image = await downloadImage(url);

        if (image !== null) {
            gallery.push(image);
        }
    }

    const asciiSlug = slugify(entry.sourceSlug);
    const baseSlug = asciiSlug === '' || /^\d+$/.test(asciiSlug) ? slugify(entry.title) : asciiSlug;
    const heading = clean(scope.find('h1, h2').first().text());

    return {
        id: entry.id,
        title: heading || entry.title,
        slug: uniqueSlug(baseSlug || String(entry.id), used),
        sourceSlug: entry.sourceSlug,
        category: entry.categories[0]?.slug ?? null,
        categories: entry.categories,
        image: await downloadImage(entry.imageUrl, entry.imageSrcset),
        gallery,
        description: description.length > 0 ? description.join('\n\n') : null,
        location: normalised.location ?? null,
        year: normalised.year ?? null,
        client: normalised.client ?? null,
        area: normalised.area ?? null,
        siteArea: normalised.siteArea ?? null,
        storeys: normalised.storeys ?? null,
        projectType: normalised.projectType ?? null,
        facts,
        status: 'completed',
        sourceUrl: entry.sourceUrl,
        scrapedAt,
    };
}

function parseCounter(raw: string): { value: number; suffix: string } | null {
    const match = clean(raw).match(/^(\d[\d,]*)\s*(.*)$/);

    return match ? { value: parseInt(match[1].replace(/,/g, ''), 10), suffix: match[2] } : null;
}

async function scrapeServices(): Promise<{ groups: ServiceGroupSummary[]; services: Service[]; stats: Stat[] }> {
    console.log('\nServices');
    const groups: ServiceGroupSummary[] = [];
    const services: Service[] = [];
    const stats: Stat[] = [];
    const used = new Set<string>();

    for (const { group, url } of SERVICE_PAGES) {
        const $ = await fetchPage(url);
        const widgets = $('.elementor-widget-hub_fancy_heading, .elementor-widget-ld_counter').toArray().map((element) => $(element));
        const textOf = (widget: Nodes): string => clean(widget.find('.ld-fh-element').first().text());
        const tagOf = (widget: Nodes): string => widget.find('.ld-fh-element').first().prop('tagName')?.toLowerCase() ?? '';

        // Division summary: the heading and paragraph that follow the "About us" eyebrow.
        const aboutIndex = widgets.findIndex((widget) => /^about us$/i.test(textOf(widget)));
        const aboutTitle = aboutIndex >= 0 ? widgets.slice(aboutIndex + 1).find((widget) => /^h[1-4]$/.test(tagOf(widget))) : undefined;
        const aboutText = aboutTitle ? widgets.slice(widgets.indexOf(aboutTitle) + 1).find((widget) => tagOf(widget) === 'p') : undefined;

        groups.push({
            group,
            title: aboutTitle ? nullable(textOf(aboutTitle)) : null,
            summary: aboutText ? nullable(textOf(aboutText)) : null,
            sourceUrl: url,
        });

        // Each service is a column holding exactly one heading (usually <h2>, sometimes <h6>) and one <p> description.
        $('.elementor-widget-wrap').each((_, element) => {
            const wrap = $(element);
            const children = wrap.children('.elementor-element');
            const headings = children.filter('.elementor-widget-hub_fancy_heading').find('h2.ld-fh-element, h3.ld-fh-element, h4.ld-fh-element, h5.ld-fh-element, h6.ld-fh-element');
            const paragraphs = children.filter('.elementor-widget-hub_fancy_heading').find('p.ld-fh-element');

            if (children.length !== 2 || headings.length !== 1 || paragraphs.length !== 1) {
                return;
            }

            const title = clean(headings.text());
            const description = nullable(paragraphs.text());

            if (title === '' || (aboutTitle && title === textOf(aboutTitle))) {
                return;
            }

            services.push({ id: uniqueSlug(slugify(title), used), title, description, group, sourceUrl: url, scrapedAt });
        });

        // Counters: "Projects Completed" (heading above) and "Years of experience" (bold text below).
        widgets.forEach((widget, index) => {
            if (!widget.hasClass('elementor-widget-ld_counter')) {
                return;
            }

            const counter = parseCounter(widget.find('.lqd-counter-element span').first().text());
            const before = widgets[index - 1] ? textOf(widgets[index - 1]) : '';
            const after = widgets[index + 1] ? clean(widgets[index + 1].find('b, strong').first().text()) : '';

            if (counter === null) {
                return;
            }

            if (/^projects completed$/i.test(before)) {
                stats.push({ ...counter, label: `${group} projects completed`, sourceUrl: url, scrapedAt });
            } else if (/^years of experience\.?$/i.test(after) && !stats.some((stat) => /years of experience/i.test(stat.label))) {
                stats.push({ ...counter, label: 'Years of experience', sourceUrl: url, scrapedAt });
            }
        });
    }

    // Lead with years of experience, then the per-division project counts.
    stats.sort((a, b) => Number(/years/i.test(b.label)) - Number(/years/i.test(a.label)));

    return { groups, services, stats };
}

// ---------------------------------------------------------------------------
// Main
// ---------------------------------------------------------------------------

async function listFiles(directory: string): Promise<string[]> {
    if (!existsSync(directory)) {
        return [];
    }

    const entries = await readdir(directory, { withFileTypes: true, recursive: true });

    return entries
        .filter((entry) => entry.isFile())
        .map((entry) => path.relative(PUBLIC_ROOT, path.join(entry.parentPath, entry.name)).split(path.sep).join('/'));
}

function report(dataset: Dataset): void {
    const missing = (field: keyof CompletedProject): number => dataset.completedProjects.filter((project) => project[field] === null).length;
    const projects = dataset.completedProjects.length;

    console.log('\nSummary');
    console.log(`  Team members:        ${dataset.teamMembers.length} (${dataset.teamMembers.filter((member) => member.photo === null).length} without photo)`);
    console.log(`  Completed projects:  ${projects} (${dataset.completedProjects.reduce((sum, project) => sum + project.gallery.length, 0)} gallery images)`);
    console.log(`  Services:            ${dataset.services.length} in ${dataset.serviceGroups.length} groups`);
    console.log(`  Stats:               ${dataset.stats.map((stat) => `${stat.value}${stat.suffix} ${stat.label}`).join('; ')}`);
    console.log(`  Missing per project: description ${missing('description')}/${projects}, location ${missing('location')}/${projects}, year ${missing('year')}/${projects}, client ${missing('client')}/${projects}, area ${missing('area')}/${projects}`);

    if (warnings.length > 0) {
        console.log(`\n${warnings.length} warning(s):`);
        warnings.forEach((warning) => console.log(`  - ${warning}`));
    }
}

async function main(): Promise<void> {
    console.log(`Scraping ${ORIGIN} at ${scrapedAt}`);

    const company = await scrapeCompany();
    const teamMembers = await scrapeTeam();
    const listing = await scrapeProjectListing();

    console.log(`\nProject details (${listing.entries.length})`);
    const used = new Set<string>();
    const completedProjects: CompletedProject[] = [];

    for (const entry of listing.entries) {
        completedProjects.push(await scrapeProject(entry, used));
    }

    const { groups, services, stats } = await scrapeServices();

    const dataset: Dataset = {
        meta: { source: ORIGIN, scrapedAt, generator: 'scripts/scrape-foundrio.ts' },
        company,
        teamMembers,
        projectCategories: listing.categories,
        completedProjects,
        serviceGroups: groups,
        services,
        stats,
    };

    await mkdir(path.dirname(DATA_FILE), { recursive: true });
    await writeFile(DATA_FILE, `${JSON.stringify(dataset, null, 4)}\n`);
    console.log(`\nWrote ${path.relative(ROOT, DATA_FILE)}`);

    // Never delete automatically: list files that the new data no longer uses.
    const referenced = new Set<string>();
    const collect = (image: ImageAsset | null): void => image?.srcset.forEach(({ src }) => referenced.add(src));
    teamMembers.forEach((member) => collect(member.photo));
    completedProjects.forEach((project) => [project.image, ...project.gallery].forEach(collect));
    const orphaned = (await listFiles(IMAGE_ROOT)).filter((file) => !referenced.has(file));

    if (orphaned.length > 0) {
        warnings.push(`${orphaned.length} file(s) in public/images/foundrio are no longer referenced (not deleted): ${orphaned.slice(0, 10).join(', ')}${orphaned.length > 10 ? ', …' : ''}`);
    }

    report(dataset);
}

main().catch((error: unknown) => {
    console.error(error);
    process.exitCode = 1;
});
