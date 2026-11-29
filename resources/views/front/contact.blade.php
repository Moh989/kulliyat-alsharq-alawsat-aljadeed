@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',$page_data->contact_title.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>$page_data->contact_title,'eyebrow'=>$isEnglish ? 'WE ARE HERE TO HELP' : 'نحن هنا لمساعدتك'])
<section class="meuc-section"><div class="meuc-container">
    <div class="meuc-contact-grid">
        <div>
            <p class="meuc-eyebrow">{{ $isEnglish ? 'GET IN TOUCH' : 'تواصل معنا' }}</p>
            <h2>{{ $isEnglish ? 'Questions about study, admission or services?' : 'عندك سؤال عن الدراسة أو القبول أو الخدمات؟' }}</h2>
            @if(trim(strip_tags((string)$page_data->contact_detail)) !== '')<div class="meuc-rich-text">{!! $page_data->contact_detail !!}</div>@endif
            <div class="meuc-contact-cards">
                <div class="meuc-contact-card"><i class="fas fa-map-marker-alt" aria-hidden="true"></i><div><small>{{ $isEnglish ? 'Address' : 'العنوان' }}</small><strong>{{ \App\Support\SiteContent::address($isEnglish) }}</strong></div></div>
                @if($global_setting_data->top_bar_email_status === 'Show' && $global_setting_data->top_bar_email)<div class="meuc-contact-card"><i class="fas fa-envelope" aria-hidden="true"></i><div><small>{{ EMAIL_ADDRESS }}</small><a href="mailto:{{ $global_setting_data->top_bar_email }}" dir="ltr">{{ $global_setting_data->top_bar_email }}</a></div></div>@endif
                @if($global_setting_data->top_bar_tel)<div class="meuc-contact-card"><i class="fas fa-phone-alt" aria-hidden="true"></i><div><small>{{ $isEnglish ? 'Phone' : 'الهاتف' }}</small><a href="tel:{{ $global_setting_data->top_bar_tel }}" dir="ltr">{{ $global_setting_data->top_bar_tel }}</a></div></div>@endif
            </div>
        </div>
        <div class="meuc-form-card">
            <h2>{{ $isEnglish ? 'Send us a message' : 'أرسل لنا رسالة' }}</h2>
            <p>{{ $isEnglish ? 'Submit your message to receive a tracking reference. The follow-up period is five working days.' : 'سجّل رسالتك للحصول على رقم متابعة؛ مهلة المتابعة خمسة أيام عمل.' }}</p>
            <form action="{{ route('contact_form_submit') }}" method="post" class="meuc-form" data-contact-form novalidate
                  data-pending="{{ $isEnglish ? 'Sending…' : 'جارٍ الإرسال…' }}"
                  data-invalid="{{ $isEnglish ? 'Please check the highlighted fields.' : 'يرجى مراجعة الحقول المشار إليها.' }}"
                  data-unconfirmed="{{ $isEnglish ? 'We could not confirm receipt. Your message has been kept here; check your connection before trying again.' : 'تعذّر تأكيد الاستلام. احتفظنا بالنص هنا؛ تحقّق من الاتصال قبل المحاولة مجدداً.' }}"
                  data-session-expired="{{ $isEnglish ? 'Your session has expired. Refresh this page before sending.' : 'انتهت الجلسة. حدّث الصفحة قبل الإرسال.' }}"
                  data-rate-limit="{{ $isEnglish ? 'Please wait a minute before sending another message.' : 'يرجى الانتظار دقيقة قبل إرسال رسالة أخرى.' }}">
                @csrf
                <div class="meuc-form-field">
                    <label for="contact-name">{{ NAME }}</label>
                    <input type="text" name="name" id="contact-name" autocomplete="name" value="{{ old('name') }}" maxlength="160" required aria-describedby="contact-name-error">
                    <span id="contact-name-error" class="text-danger error-text" data-contact-error="name" role="alert">@error('name'){{ $message }}@enderror</span>
                </div>
                <div class="meuc-form-field">
                    <label for="contact-email">{{ EMAIL_ADDRESS }}</label>
                    <input type="email" name="email" id="contact-email" autocomplete="email" dir="ltr" value="{{ old('email') }}" maxlength="200" required aria-describedby="contact-email-error">
                    <span id="contact-email-error" class="text-danger error-text" data-contact-error="email" role="alert">@error('email'){{ $message }}@enderror</span>
                </div>
                <div class="meuc-form-field">
                    <label for="contact-message">{{ MESSAGE }}</label>
                    <textarea name="message" id="contact-message" rows="5" maxlength="8000" required aria-describedby="contact-message-error">{{ old('message') }}</textarea>
                    <span id="contact-message-error" class="text-danger error-text" data-contact-error="message" role="alert">@error('message'){{ $message }}@enderror</span>
                </div>
                
                <div class="meuc-honeypot" aria-hidden="true"><label for="contact-website">Website</label><input id="contact-website" name="website" tabindex="-1" autocomplete="off"></div>
                <label class="meuc-consent"><input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent')) aria-describedby="contact-consent-error"><span>{{ $isEnglish ? 'I consent to the college using these details to follow up on my message.' : 'أوافق على استخدام الكلية لهذه البيانات لمتابعة رسالتي.' }} <a href="{{ route('privacy') }}">{{ $isEnglish ? 'Privacy policy' : 'سياسة الخصوصية' }}</a></span></label>
                <span id="contact-consent-error" class="error-text" data-contact-error="privacy_consent" role="alert">@error('privacy_consent'){{ $message }}@enderror</span>
                <div><button type="submit" class="meuc-button"><span data-contact-submit-label>{{ SEND_MESSAGE }}</span><i class="fas fa-paper-plane" aria-hidden="true"></i></button></div>
                <div class="meuc-contact-feedback" data-contact-feedback role="status" aria-live="polite" tabindex="-1" @if(session('contact_success')) data-state="success" @endif>{{ session('contact_success') }}</div>
            </form>
        </div>
    </div>
    @if(trim((string)$page_data->contact_map) !== '')<div class="meuc-map">{!! $page_data->contact_map !!}</div>@endif
</div></section>

<script src="{{ asset('meuc-design/contact-form.js') }}?v={{ filemtime(base_path('public/meuc-design/contact-form.js')) }}" defer></script>
@endsection
