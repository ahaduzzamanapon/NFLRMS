@extends('layouts.app')
@section('title', __('API Configuration'))

@section('content')
<form method="POST" action="{{ route('admin.api_config.save') }}" class="max-w-full space-y-5">
    @csrf

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold font-serif text-slate-900 leading-tight">{{ __('API Configuration') }}</h2>
            <p class="text-xs text-slate-500 mt-1 font-medium">{{ __('Third-party integrations · secrets stored encrypted · rotate keys quarterly (BRS §5.14 · NFR-SEC-04)') }}</p>
        </div>
        <button type="submit" class="px-4 py-2 bg-gov-green hover:bg-gov-light text-white font-semibold text-xs rounded-lg transition-colors flex items-center space-x-1.5 shadow-sm self-start sm:self-auto">
            <span><i class="fa-solid fa-floppy-disk"></i></span><span>{{ __('Save All Settings') }}</span>
        </button>
    </div>

    <!-- Live Test / Preset Status Banner -->
    <div id="api-status-banner" class="hidden px-4 py-3 rounded-xl border text-xs font-semibold flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <i id="api-status-icon" class="fa-solid fa-circle-info"></i>
            <span id="api-status-text"></span>
        </div>
        <button type="button" onclick="document.getElementById('api-status-banner').classList.add('hidden')" class="text-xs opacity-60 hover:opacity-100"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <!-- Tabs -->
    <div class="flex overflow-x-auto no-scrollbar space-x-1 border-b border-slate-200" id="api-tabs">
        @foreach(['SMS Gateway','Email (SMTP)','Payment Gateway','NID / Identity','Webhooks'] as $i => $tab)
        <button type="button" onclick="switchTab({{ $i }})" id="tab-{{ $i }}"
                class="px-3.5 sm:px-4 py-2.5 text-xs font-semibold whitespace-nowrap transition-colors border-b-2 -mb-px
                {{ $i === 0 ? 'border-gov-green text-gov-green' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
            {{ $tab }}
        </button>
        @endforeach
    </div>

    <!-- Tab Panels -->
    @php
    $panels = [
        [
            'title' => 'SMS Gateway',
            'desc'  => 'Bulk transactional SMS · used for OTP, renewal reminders, status change alerts.',
            'providers' => ['SSL Wireless','Grameenphone SMSC','Robi Aggregator','Banglalink Enterprise'],
            'fields' => [
                ['label'=>'API Endpoint','name'=>'sms_endpoint','type'=>'text','placeholder'=>'https://smsplus.sslwireless.com/api/v3/send-sms','value'=>\App\Models\Setting::get('sms_endpoint', 'https://smsplus.sslwireless.com/api/v3/send-sms')],
                ['label'=>'API Token','name'=>'sms_token','type'=>'password','placeholder'=>'••••••••••••••••','value'=>\App\Models\Setting::get('sms_token', '')],
                ['label'=>'SID / Sender ID','name'=>'sms_sid','type'=>'text','placeholder'=>'MoHA-NFLRMS','value'=>\App\Models\Setting::get('sms_sid', 'MoHA-NFLRMS')],
                ['label'=>'Character Encoding','name'=>'sms_encoding','type'=>'text','placeholder'=>'UTF-8 (Bangla + English)','value'=>\App\Models\Setting::get('sms_encoding', 'UTF-8 (Bangla + English)')],
                ['label'=>'Rate Limit per Second','name'=>'sms_rate','type'=>'number','placeholder'=>'50','value'=>\App\Models\Setting::get('sms_rate', '50')],
            ],
        ],
        [
            'title' => 'Email (SMTP)',
            'desc'  => 'Transactional email for notifications and certificate delivery.',
            'providers' => ['Gmail SMTP','AWS SES','SendGrid','Mailgun'],
            'fields' => [
                ['label'=>'SMTP Host','name'=>'smtp_host','type'=>'text','placeholder'=>'smtp.gmail.com','value'=>\App\Models\Setting::get('smtp_host', 'smtp.gmail.com')],
                ['label'=>'SMTP Port','name'=>'smtp_port','type'=>'number','placeholder'=>'587','value'=>\App\Models\Setting::get('smtp_port', '587')],
                ['label'=>'SMTP Username','name'=>'smtp_user','type'=>'text','placeholder'=>'noreply@moha.gov.bd','value'=>\App\Models\Setting::get('smtp_user', 'noreply@moha.gov.bd')],
                ['label'=>'SMTP Password','name'=>'smtp_pass','type'=>'password','placeholder'=>'••••••••••','value'=>\App\Models\Setting::get('smtp_pass', '')],
                ['label'=>'From Name','name'=>'smtp_from','type'=>'text','placeholder'=>'NFLRMS · MoHA','value'=>\App\Models\Setting::get('smtp_from', 'NFLRMS · MoHA')],
            ],
        ],
        [
            'title' => 'Payment Gateway',
            'desc'  => 'Online fee payment integration via PayStation BD.',
            'providers' => ['PayStation Sandbox','bKash','Nagad'],
            'fields' => [
                ['label'=>'Gateway Endpoint','name'=>'pay_endpoint','type'=>'text','placeholder'=>'https://api.paystation.com.bd/initiate-payment','value'=>\App\Models\Setting::get('pay_endpoint', env('PAYSTATION_BASE_URL', 'https://api.paystation.com.bd').'/initiate-payment')],
                ['label'=>'Merchant ID (Store ID)','name'=>'pay_store_id','type'=>'text','placeholder'=>'2233-1771313076','value'=>\App\Models\Setting::get('pay_store_id', env('PAYSTATION_MERCHANT_ID', '2233-1771313076'))],
                ['label'=>'API Password (Store Password)','name'=>'pay_store_pass','type'=>'password','placeholder'=>'••••••••••','value'=>\App\Models\Setting::get('pay_store_pass', env('PAYSTATION_PASSWORD', ''))],
            ],
        ],
        [
            'title' => 'NID / Identity',
            'desc'  => 'Bangladesh NID server integration for applicant verification.',
            'providers' => ['EC NID Server','Porichoy API'],
            'fields' => [
                ['label'=>'NID API Endpoint','name'=>'nid_endpoint','type'=>'text','placeholder'=>'https://nidw.gov.bd/nid-pub/v3/verify','value'=>\App\Models\Setting::get('nid_endpoint', 'https://nidw.gov.bd/nid-pub/v3/verify')],
                ['label'=>'Client ID','name'=>'nid_client_id','type'=>'text','placeholder'=>'MOHA-NFLRMS-001','value'=>\App\Models\Setting::get('nid_client_id', 'MOHA-NFLRMS-001')],
                ['label'=>'Client Secret','name'=>'nid_secret','type'=>'password','placeholder'=>'••••••••••••••••','value'=>\App\Models\Setting::get('nid_secret', '')],
            ],
        ],
        [
            'title' => 'Webhooks',
            'desc'  => 'Outbound webhooks for status change events.',
            'providers' => [],
            'fields' => [
                ['label'=>'Application Approved URL','name'=>'wh_approved','type'=>'text','placeholder'=>'https://your-system.gov.bd/hooks/approved','value'=>\App\Models\Setting::get('wh_approved', '')],
                ['label'=>'License Issued URL','name'=>'wh_issued','type'=>'text','placeholder'=>'https://your-system.gov.bd/hooks/issued','value'=>\App\Models\Setting::get('wh_issued', '')],
                ['label'=>'Secret Key (HMAC)','name'=>'wh_secret','type'=>'password','placeholder'=>'••••••••••••••••','value'=>\App\Models\Setting::get('wh_secret', '')],
            ],
        ],
    ];
    @endphp

    @foreach($panels as $i => $panel)
    <div id="panel-{{ $i }}" class="{{ $i !== 0 ? 'hidden' : '' }}">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="text-sm font-semibold text-slate-900">{{ $panel['title'] }}</div>
                    <div class="text-[11px] text-slate-500 font-normal mt-0.5">{{ $panel['desc'] }}</div>
                </div>
                <div class="flex items-center space-x-2 self-start sm:self-auto">
                    <button type="button" onclick="testConnection({{ $i }}, this)" class="px-3 py-1.5 border border-slate-200 text-xs font-semibold text-slate-600 rounded-lg hover:bg-slate-50 transition-colors">{{ __('Test connection') }}</button>
                    <button type="submit" class="px-3 py-1.5 bg-gov-green hover:bg-gov-light text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">{{ __('Save') }}</button>
                </div>
            </div>

            @if(!empty($panel['providers']))
            <div class="p-4 sm:p-5 border-b border-slate-100">
                <label class="text-[10px] font-semibold uppercase text-slate-500 tracking-wider block mb-2">{{ __('Provider') }}</label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" data-provider-group="{{ $i }}">
                    @foreach($panel['providers'] as $j => $provider)
                    <button type="button" onclick="selectProvider(this, {{ $i }}, '{{ addslashes($provider) }}')" class="provider-btn py-2 px-3 rounded-lg border text-xs font-semibold transition-colors
                        {{ $j === 0 ? 'border-gov-green bg-gov-green/5 text-gov-green' : 'border-slate-200 text-slate-600 hover:border-gov-green hover:text-gov-green' }}">
                        {{ $provider }}
                    </button>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                @foreach($panel['fields'] as $field)
                <div class="{{ $field['name'] === 'sms_endpoint' || $field['name'] === 'pay_endpoint' || $field['name'] === 'nid_endpoint' ? 'sm:col-span-2' : '' }}">
                    <label class="text-[10px] font-semibold uppercase text-slate-700 tracking-wider block mb-1.5">{{ $field['label'] }}</label>
                    <div class="relative">
                        <input type="{{ $field['type'] }}" name="{{ $field['name'] }}" placeholder="{{ $field['placeholder'] }}" value="{{ $field['value'] }}"
                               class="w-full px-3.5 py-2.5 text-xs rounded-lg border border-slate-200 outline-none focus:ring-1 focus:ring-gov-green bg-white">
                        @if($field['type'] === 'password')
                        <button type="button" onclick="togglePasswordVisibility(this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs"><i class="fa-solid fa-eye"></i></button>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endforeach
</form>
@endsection

@section('scripts')
<script>
function switchTab(idx) {
    document.querySelectorAll('[id^="panel-"]').forEach((p,i) => p.classList.toggle('hidden', i !== idx));
    document.querySelectorAll('[id^="tab-"]').forEach((t,i) => {
        t.className = t.className.replace(/border-gov-green text-gov-green|border-transparent text-slate-500 hover:text-slate-800/g, '');
        t.className += i === idx ? ' border-gov-green text-gov-green' : ' border-transparent text-slate-500 hover:text-slate-800';
    });
}

function togglePasswordVisibility(btn) {
    const input = btn.previousElementSibling;
    if (input) {
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = '<i class="fa-solid fa-eye-slash"></i>';
        } else {
            input.type = 'password';
            btn.innerHTML = '<i class="fa-solid fa-eye"></i>';
        }
    }
}

const PROVIDER_PRESETS = {
    'SSL Wireless': { sms_endpoint: 'https://smsplus.sslwireless.com/api/v3/send-sms', sms_sid: 'MoHA-NFLRMS', sms_rate: '50' },
    'Grameenphone SMSC': { sms_endpoint: 'https://gpcmp.grameenphone.com/ecmapigw/webresources/ecmapigw.v2', sms_sid: 'NFLRMS-GP', sms_rate: '100' },
    'Robi Aggregator': { sms_endpoint: 'https://api.mobireach.com.bd/SendTextMessage', sms_sid: 'NFLRMS-ROBI', sms_rate: '60' },
    'Banglalink Enterprise': { sms_endpoint: 'https://vas.banglalink.net/sendSMS/sendSMS', sms_sid: 'NFLRMS-BL', sms_rate: '60' },
    'Gmail SMTP': { smtp_host: 'smtp.gmail.com', smtp_port: '587' },
    'AWS SES': { smtp_host: 'email-smtp.ap-southeast-1.amazonaws.com', smtp_port: '587' },
    'SendGrid': { smtp_host: 'smtp.sendgrid.net', smtp_port: '587' },
    'Mailgun': { smtp_host: 'smtp.mailgun.org', smtp_port: '587' },
    'PayStation Sandbox': { pay_endpoint: 'https://sandbox.paystation.com.bd/initiate-payment' },
    'bKash': { pay_endpoint: 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout/create' },
    'Nagad': { pay_endpoint: 'https://api.mynagad.com/api/dfs/check-out/initialize' },
    'EC NID Server': { nid_endpoint: 'https://nidw.gov.bd/nid-pub/v3/verify' },
    'Porichoy API': { nid_endpoint: 'https://api.porichoybd.com/api/v2/verifications/autofill' },
};

function showApiBanner(type, message) {
    const banner = document.getElementById('api-status-banner');
    const icon = document.getElementById('api-status-icon');
    const text = document.getElementById('api-status-text');
    if (!banner || !text) return;

    banner.className = 'px-4 py-3 rounded-xl border text-xs font-semibold flex items-center justify-between gap-2 ';
    if (type === 'success') {
        banner.className += 'bg-emerald-50 border-emerald-200 text-emerald-800';
        if (icon) icon.className = 'fa-solid fa-circle-check text-emerald-600';
    } else if (type === 'warning') {
        banner.className += 'bg-amber-50 border-amber-200 text-amber-800';
        if (icon) icon.className = 'fa-solid fa-triangle-exclamation text-amber-600';
    } else {
        banner.className += 'bg-rose-50 border-rose-200 text-rose-800';
        if (icon) icon.className = 'fa-solid fa-circle-xmark text-rose-600';
    }
    text.textContent = message;
    banner.classList.remove('hidden');
}

function selectProvider(btn, panelIdx, providerName) {
    const group = document.querySelector(`[data-provider-group="${panelIdx}"]`);
    if (group) {
        group.querySelectorAll('.provider-btn').forEach(b => {
            b.className = 'provider-btn py-2 px-3 rounded-lg border text-xs font-semibold transition-colors border-slate-200 text-slate-600 hover:border-gov-green hover:text-gov-green';
        });
    }
    btn.className = 'provider-btn py-2 px-3 rounded-lg border text-xs font-semibold transition-colors border-gov-green bg-gov-green/5 text-gov-green';

    const preset = PROVIDER_PRESETS[providerName];
    if (preset) {
        Object.entries(preset).forEach(([fieldName, val]) => {
            const input = document.querySelector(`input[name="${fieldName}"]`);
            if (input) input.value = val;
        });
    }
    showApiBanner('success', `Applied '${providerName}' preset configuration. Click Save to persist changes.`);
}

async function testConnection(panelIdx, btn) {
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Testing...';

    const serviceMap = ['sms', 'smtp', 'payment', 'nid', 'webhook'];
    const service = serviceMap[panelIdx] || 'api';

    let payload = { service };
    if (service === 'sms') {
        payload.endpoint = document.querySelector('input[name="sms_endpoint"]')?.value || '';
    } else if (service === 'smtp') {
        payload.host = document.querySelector('input[name="smtp_host"]')?.value || '';
        payload.port = document.querySelector('input[name="smtp_port"]')?.value || '587';
    } else if (service === 'payment') {
        payload.endpoint = document.querySelector('input[name="pay_endpoint"]')?.value || '';
    } else if (service === 'nid') {
        payload.endpoint = document.querySelector('input[name="nid_endpoint"]')?.value || '';
    } else {
        payload.endpoint = document.querySelector('input[name="wh_approved"]')?.value || document.querySelector('input[name="wh_issued"]')?.value || '';
    }

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value || '';
        const res = await fetch('{{ route("admin.api_config.test") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        showApiBanner(data.status || (res.ok ? 'success' : 'error'), data.message || 'Connection test finished.');
    } catch (err) {
        showApiBanner('error', 'Failed to run connection test. Please try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
}
</script>
@endsection
