 
<div class="flex flex-col items-center justify-center p-6">
    @if($qr)
        <p class="text-sm text-gray-500 mb-4">WhatsApp uygulamanızdan bu QR kodu okutun</p>
        <img src="{{ $qr }}" alt="QR Code" class="w-64 h-64" />
    @else
        <p class="text-sm text-gray-500">QR kod henüz oluşmadı.</p>
    @endif
</div>