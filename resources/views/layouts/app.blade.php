<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') — Filekeep</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <header class="site-header">
            <div class="container page-container d-flex align-items-center justify-content-between gap-3">
                <a href="{{ route('upload') }}" class="brand" aria-label="Filekeep — Home"><span class="brand-mark" aria-hidden="true">f.</span>filekeep<span class="brand-dot">.</span></a>
                <nav class="nav page-nav" aria-label="Main navigation">
                    <a class="nav-link {{ request()->routeIs('upload') ? 'active' : '' }}" href="{{ route('upload') }}" @if(request()->routeIs('upload')) aria-current="page" @endif>Upload</a>
                    <a class="nav-link {{ request()->routeIs('documents.index') ? 'active' : '' }}" href="{{ route('documents.index') }}" @if(request()->routeIs('documents.index')) aria-current="page" @endif>Files</a>
                </nav>
            </div>
        </header>
        <main class="container page-container pb-5">
            <div class="page-heading"><h1>@yield('title')</h1></div>
            <div class="row g-4 align-items-start">
                <section class="col-lg-8" aria-label="@yield('title')">
                    @yield('content')
                </section>
                <aside class="col-lg-4" aria-labelledby="storage-title">
                    @include('partials.retention')
                </aside>
            </div>
        </main>
    </body>
</html>
