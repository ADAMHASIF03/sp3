<div class="max-w-[85rem] px-4 py-10 sm:px-6 lg:px-8 lg:py-14 mx-auto">
  <div class="mx-auto max-w-2xl">

    <div class="skydash-card">
      <div class="skydash-card-head">
        <h2 class="skydash-card-title text-xl sm:text-2xl">Edit Faculty</h2>
        <p class="skydash-card-sub">Faculty Form</p>
      </div>

      <form wire:submit="update" class="space-y-6">
        <div>
          <label class="skydash-label" for="faculty_name">Faculty Name</label>
          <input id="faculty_name" type="text" wire:model="faculty_name"
                 class="skydash-input" placeholder="Faculty Name">
          @error('faculty_name')
           <span class="text-red-500">{{ $message }}</span>
          @enderror
        </div>

        <div>
          <label class="skydash-label" for="faculty_code">Faculty Code</label>
          <input id="faculty_code" type="text" wire:model="faculty_code"
                 class="skydash-input" placeholder="Faculty code">
              @error('faculty_code')
            <span class="text-red-500">{{ $message }}</span>
          @enderror
        </div>

        <div class="pt-2">
          <button type="submit" class="skydash-btn skydash-btn-primary skydash-btn--full">
            <div wire:loading class="animate-spin inline-block size-5 border-2 border-current border-t-transparent rounded-full" aria-label="loading"></div>
            Submit
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
