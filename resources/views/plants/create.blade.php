@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-2xl"><a class="text-sm text-emerald-700" href="{{ route('plants.index') }}">← بازگشت به گیاهان</a><h1 class="mt-3 text-3xl font-bold">افزودن گیاه</h1>@include('plants.form', ['action' => route('plants.store'), 'button' => 'ثبت گیاه', 'fertilizers' => $fertilizers, 'catalogPlant' => $catalogPlant])</div>
@endsection
