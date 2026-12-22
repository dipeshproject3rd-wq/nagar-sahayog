@if (session('success'))
    <div class="alert-success mb-4" role="status">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert-error mb-4" role="alert">{{ session('error') }}</div>
@endif