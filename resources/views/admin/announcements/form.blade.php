@extends('layouts.admin')
@section('content')
<main class="mx-auto max-w-3xl space-y-5 p-6">
<a href="{{ route('admin.announcements.index') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:w-auto">
    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M9 12h12"/></svg>
    Back to Announcements
</a>
<h1 class="text-2xl font-bold">{{ $announcement->exists ? 'Edit announcement' : 'Create announcement' }}</h1>
<form method="POST" action="{{ $announcement->exists ? route('admin.announcements.update',$announcement) : route('admin.announcements.store') }}" class="space-y-4 rounded-xl bg-white p-6 shadow">@csrf @if($announcement->exists) @method('PUT') @endif
@if($errors->any())<div class="rounded bg-red-50 p-3 text-red-700">{{ $errors->first() }}</div>@endif
<label class="block">Title<input name="title" required maxlength="180" value="{{ old('title',$announcement->title) }}" class="mt-1 w-full rounded border p-2"></label>
<label class="block">Content<textarea name="body" required rows="8" class="mt-1 w-full rounded border p-2">{{ old('body',$announcement->body) }}</textarea></label>
<label class="block">Audience region<select name="region_id" class="mt-1 w-full rounded border p-2"><option value="">All residents</option>@foreach($regions as $region)<option value="{{ $region->id }}" @selected(old('region_id',$announcement->region_id)==$region->id)>{{ $region->name }}</option>@endforeach</select></label>
<label class="block">Publication date<input type="date" name="published_at" value="{{ old('published_at',$announcement->published_at?->format('Y-m-d')) }}" class="mt-1 w-full rounded border p-2"><span class="text-xs text-slate-500">Publishing with a future date schedules resident visibility.</span></label>
<label class="block">Expiry (optional)<input type="date" name="expires_at" value="{{ old('expires_at',$announcement->expires_at?->format('Y-m-d')) }}" class="mt-1 w-full rounded border p-2"></label>
<div class="flex flex-wrap gap-3">
    <button type="submit" name="submission_action" value="draft" class="rounded bg-slate-100 px-4 py-2 font-semibold text-slate-700 transition hover:bg-slate-200">Save Draft</button>
    <button type="submit" name="submission_action" value="publish" class="rounded bg-blue-700 px-4 py-2 font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Publish Now</button>
    <a href="{{ route('admin.announcements.index') }}" class="rounded border border-slate-200 px-4 py-2 font-semibold text-slate-700 transition hover:bg-slate-50">Back</a>
</div></form></main>
@endsection
