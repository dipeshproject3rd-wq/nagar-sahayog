<x-layouts.app title="Dashboard">
    <div class="card">
        <h1 class="page-title">Welcome, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-slate-600">You are logged in as <strong>{{ auth()->user()->role->label() }}</strong>.</p>
    </div>
</x-layouts.app>