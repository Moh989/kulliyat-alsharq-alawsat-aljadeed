<aside class="meuc-chat" id="meuc-chat" aria-label="{{ $isEnglish?'College chat':'دردشة الكلية' }}" data-chat-embed="https://embed.tawk.to/6b085667862c143cb4175021/1k8c931o4">
    <div class="meuc-chat-fallback" id="meuc-chat-fallback" hidden>
        <p role="status">{{ $isEnglish?'We could not connect to the chat. You can open it in a separate window or contact the college.':'تعذّر الاتصال بالدردشة. تگدر تفتحها بنافذة مستقلة أو تتواصل ويّا الكلية.' }}</p>
        <a href="https://tawk.to/chat/6b085667862c143cb4175021/1k8c931o4" target="_blank" rel="noopener noreferrer">{{ $isEnglish?'Open chat in a new window':'فتح الدردشة بنافذة مستقلة' }}</a>
        <a href="{{ route('contact') }}">{{ $isEnglish?'Contact the college':'صفحة التواصل' }}</a>
        <button type="button" data-chat-dismiss aria-label="{{ $isEnglish?'Dismiss message':'إغلاق التنبيه' }}">×</button>
    </div>
    <a class="meuc-chat-launcher" id="meuc-chat-launcher" href="https://tawk.to/chat/6b085667862c143cb4175021/1k8c931o4" target="_blank" rel="noopener noreferrer" role="button" aria-haspopup="dialog" aria-expanded="false" aria-label="{{ $isEnglish?'Open Middle East University College chat':'فتح دردشة كلية الشرق الأوسط الجامعة' }}">
        <span class="meuc-chat-icon" aria-hidden="true"><svg width="25" height="25" viewBox="0 0 24 24" fill="none"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l-3 3v-9.5A9.5 9.5 0 0 1 11.5 3H13a7 7 0 0 1 7 7v1.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M7 10h8M7 14h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
        <span class="meuc-chat-copy"><strong>{{ $isEnglish?'College chat':'دردشة الكلية' }}</strong><small id="meuc-chat-status" aria-live="polite">{{ $isEnglish?'Private chat with the college team':'محادثة خاصة بينك وفريق الكلية' }}</small></span>
        <svg class="meuc-chat-arrow" width="17" height="17" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m7 4 6 6-6 6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </a>
</aside>
