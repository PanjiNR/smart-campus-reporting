@if(session('success'))
    <div class="alert alert-success mb-5">
        <x-icon name="check" class="h-5 w-5 shrink-0" />
        <p>{{ session('success') }}</p>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-error mb-5">
        <x-icon name="alert" class="h-5 w-5 shrink-0" />
        <p>{{ session('error') }}</p>
    </div>
@endif

@if(session('info'))
    <div class="alert alert-info mb-5">
        <x-icon name="info" class="h-5 w-5 shrink-0" />
        <p>{{ session('info') }}</p>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-error mb-5">
        <x-icon name="alert" class="h-5 w-5 shrink-0" />
        <div>
            <p class="font-semibold">Periksa kembali isian berikut:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
