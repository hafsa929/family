@extends('layouts.app')

@section('title', 'كشف حساب')
@section('subtitle', $member->name.' · '.$member->phone)
@section('back', route('members'))

@section('actions')
    <a class="btn btn-primary btn-sm" href="{{ route('members.statement.pdf', [$member, 'print' => 1]) }}" target="_blank">@include('partials.icon', ['name' => 'printer']) <span class="hide-mobile">طباعة / PDF</span></a>
    <button class="btn btn-wa hide-mobile" data-share="{{ \App\Http\Controllers\UserController::shareLink($member) }}" data-text="{{ "السلام عليكم،\n\nهذا كشف حساب العضو: ".$member->name."\n\nيمكنك الاطلاع على الكشف من خلال الرابط التالي:" }}">
        @include('partials.icon', ['name' => 'share']) مشاركة
    </button>
@endsection

@section('content')
    @include('members._statement')

    <div class="hide-desktop no-print" style="margin-top:16px">
        <button class="btn btn-wa btn-block" data-share="{{ \App\Http\Controllers\UserController::shareLink($member) }}" data-text="{{ "السلام عليكم،\n\nهذا كشف حساب العضو: ".$member->name."\n\nيمكنك الاطلاع على الكشف من خلال الرابط التالي:" }}">
            @include('partials.icon', ['name' => 'share']) مشاركة الكشف مع العضو
        </button>
    </div>
@endsection
