<div class="p-6">
    <flux:heading size="xl">Manual Video</flux:heading>
    <flux:subheading class="mb-6">Video panduan penggunaan sistem untuk pensyarah.</flux:subheading>

    <div class="overflow-hidden rounded-xl border dark:border-zinc-700">
        <video
            controls
            class="w-full aspect-video bg-black"
            preload="metadata"
        >
            <source src="{{ route('lecturer.help.video.stream') }}" type="video/mp4">
            Browser anda tidak menyokong paparan video.
        </video>
    </div>
</div>