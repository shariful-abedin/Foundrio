{{-- Plain-text part of the email: it is never rendered as HTML, so values are printed unescaped. --}}
Hello {!! $inquiry->name !!},

Thank you for reaching out to Foundrio!

We have successfully received your project request. We appreciate your interest in working with our team.

Our team will carefully review your project requirements and get back to you as soon as possible to discuss the next steps.

Here is a summary of your submission:

@foreach ($summary as $label => $value)
- {!! $label !!}: {!! $value !!}
@endforeach

If you have any additional information or questions, feel free to reply to this email.

We look forward to working with you and bringing your ideas to life!

Best Regards,
Foundrio Team
Website: {!! $websiteUrl !!}
Email: {!! $officeEmail !!}
