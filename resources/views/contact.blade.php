<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#132b46">
    <meta name="description" content="Contact JCI Carmona about membership, partnerships, community projects, media requests, or JCISTEM account support.">
    <title>Contact us | JCI Carmona</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/brand/favicon.png') }}">
    @include('shared.public-fonts')
    <link rel="stylesheet" href="{{ asset('assets/css/public.css') }}?v={{ filemtime(public_path('assets/css/public.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}?v={{ filemtime(public_path('assets/css/landing.css')) }}">
    <script defer src="{{ asset('assets/js/landing.js') }}?v={{ filemtime(public_path('assets/js/landing.js')) }}"></script>
<link rel="stylesheet" href="{{ asset('assets/css/chapter-public.css') }}?v={{ filemtime(public_path('assets/css/chapter-public.css')) }}">
</head>
<body id="top">
@include('shared.public-header')
<main id="main" class="contact-page">
    <section class="contact-intro"><div class="shell contact-intro-grid">
        <div><p class="eyebrow">Contact JCI Carmona</p><h1>How can<br><span>we help you?</span></h1><p>Ask about joining JCI Carmona, helping with a project, or working with the chapter.</p></div>
        <div class="contact-route-list" aria-label="Types of inquiries"><span><x-icon name="users" />Membership &amp; orientation</span><span><x-icon name="handshake" />Projects &amp; partnerships</span><span><x-icon name="megaphone" />Media &amp; speaking requests</span><span><x-icon name="support" />Member portal support</span></div>
    </div></section>
    <section class="section shell contact-layout">
        <form class="public-contact-form" method="POST" action="{{ route('contact.store') }}">
            @csrf
            @if($errors->any())<div class="contact-errors" role="alert"><strong>Please check the form.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div class="contact-form-grid">
                <label for="contact-name"><span>Full name <em>Required</em></span><input id="contact-name" name="name" value="{{ old('name') }}" required autocomplete="name" maxlength="120" @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror>@error('name')<small class="field-error" id="contact-name-error">{{ $message }}</small>@enderror</label>
                <label for="contact-email"><span>Email address <em>Required</em></span><input id="contact-email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" maxlength="200" aria-describedby="contact-email-hint{{ $errors->has('email') ? ' contact-email-error' : '' }}" @error('email') aria-invalid="true" @enderror><small id="contact-email-hint">Use an email address where the chapter can reach you.</small>@error('email')<small class="field-error" id="contact-email-error">{{ $message }}</small>@enderror</label>
                <label for="contact-phone"><span>Mobile number <small>Optional</small></span><input id="contact-phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" maxlength="40" @error('phone') aria-invalid="true" aria-describedby="contact-phone-error" @enderror>@error('phone')<small class="field-error" id="contact-phone-error">{{ $message }}</small>@enderror</label>
                <label for="contact-organization"><span>Organization <small>Optional</small></span><input id="contact-organization" name="organization" value="{{ old('organization') }}" autocomplete="organization" maxlength="160" @error('organization') aria-invalid="true" aria-describedby="contact-organization-error" @enderror>@error('organization')<small class="field-error" id="contact-organization-error">{{ $message }}</small>@enderror</label>
                <label class="contact-form-full" for="contact-category"><span>How can we help? <em>Required</em></span><select id="contact-category" name="category" required @error('category') aria-invalid="true" aria-describedby="contact-category-error" @enderror><option value="">Select a topic</option>@foreach($categories as $value => $label)<option value="{{ $value }}" @selected(old('category', request('category')) === $value)>{{ $label }}</option>@endforeach</select>@error('category')<small class="field-error" id="contact-category-error">{{ $message }}</small>@enderror</label>
                <label class="contact-form-full" for="contact-subject"><span>Subject <em>Required</em></span><input id="contact-subject" name="subject" value="{{ old('subject', is_string(request('subject')) ? mb_substr(request('subject'), 0, 180) : '') }}" required maxlength="180" placeholder="A short summary of your inquiry" @error('subject') aria-invalid="true" aria-describedby="contact-subject-error" @enderror>@error('subject')<small class="field-error" id="contact-subject-error">{{ $message }}</small>@enderror</label>
                <label class="contact-form-full" for="contact-message"><span>Message <em>Required</em></span><textarea id="contact-message" name="message" required minlength="30" maxlength="5000" rows="7" placeholder="Share the relevant details, preferred next step, and any useful dates." aria-describedby="contact-message-hint{{ $errors->has('message') ? ' contact-message-error' : '' }}" @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea><small id="contact-message-hint">30–5,000 characters. Please do not include passwords or financial account details.</small>@error('message')<small class="field-error" id="contact-message-error">{{ $message }}</small>@enderror</label>
                <label class="contact-honeypot" aria-hidden="true" tabindex="-1">Website<input name="website" tabindex="-1" autocomplete="off"></label>
                <label class="contact-consent contact-form-full" for="contact-consent"><input id="contact-consent" type="checkbox" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-invalid="true" aria-describedby="contact-consent-error" @enderror><span>I agree that JCI Carmona may use the details above to review and respond to this inquiry. <em>Required</em>@error('consent')<small class="field-error" id="contact-consent-error">{{ $message }}</small>@enderror</span></label>
            </div>
            <div class="contact-form-footer"><p>Chapter administrators use your details to review and answer your inquiry.</p><button class="button button-primary" type="submit">Send inquiry <x-icon name="send" /></button></div>
        </form>
        <aside class="contact-guidance contact-details"><p class="eyebrow">Contact JCI Carmona</p><h2>General inquiries</h2><p>Send your question or idea using this form. A chapter administrator will review your message.</p><div class="contact-detail-list"><div><span class="contact-detail-icon"><x-icon name="phone" /></span><p><strong>Call JCI Carmona</strong><a href="tel:{{ config('chapter.phone_uri') }}">{{ config('chapter.phone') }}</a></p></div><div><span class="contact-detail-icon"><x-icon name="mail" /></span><p><strong>Email the chapter</strong><a href="mailto:{{ config('chapter.email') }}">{{ config('chapter.email') }}</a></p></div><div><span class="contact-detail-icon"><x-icon name="mapPin" /></span><p><strong>Chapter location</strong><a href="{{ config('chapter.map_url') }}" target="_blank" rel="noopener noreferrer">{{ config('chapter.public_address') }}</a></p></div><div><span class="contact-detail-icon"><x-icon name="clipboardCheck" /></span><p><strong>What happens next</strong>After sending, you will receive a reference number. Keep it for follow-up.</p></div><div><span class="contact-detail-icon"><x-icon name="link" /></span><p><strong>Connect with the chapter</strong><a href="{{ config('chapter.facebook_url') }}" target="_blank" rel="noopener noreferrer">Facebook</a><span aria-hidden="true"> · </span><a href="{{ config('chapter.instagram_url') }}" target="_blank" rel="noopener noreferrer">Instagram</a></p></div></div><div class="contact-response-note"><strong>Choose the closest topic</strong><p>Membership, projects and partnerships, media requests, or member portal support. Fields marked required must be completed.</p></div></aside>
    </section>

</main>
@include('shared.public-footer')
</body>
</html>
