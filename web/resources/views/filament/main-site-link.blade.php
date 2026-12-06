{{-- Top-bar button back to the public website. Inline styles (the admin theme does not compile app Tailwind).
     Contrast: #0a4a50 on white 9.6:1; hover #fff on #0b6f76 5.9:1. --}}
<a href="{{ url('/') }}" target="_blank" rel="noopener"
   title="Open the public MAP website in a new tab"
   style="display:inline-flex;align-items:center;gap:6px;margin-inline-end:10px;padding:6px 12px;border:1px solid #0b6f76;border-radius:8px;background:#fff;color:#0a4a50;font-size:13px;font-weight:600;line-height:1.2;text-decoration:none;white-space:nowrap"
   onmouseover="this.style.background='#0b6f76';this.style.color='#fff'" onmouseout="this.style.background='#fff';this.style.color='#0a4a50'">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/></svg>
    <span>Main website</span>
</a>
