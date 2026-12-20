@extends('errors.layout')

@section('title', '403 - অ্যাক্সেস নিষিদ্ধ')

@section('glow_color', 'rgba(239, 68, 68, 0.18)')
@section('badge_bg', 'rgba(239, 68, 68, 0.15)')
@section('badge_color', '#f87171')
@section('badge_border', 'rgba(239, 68, 68, 0.35)')
@section('badge_icon', 'fa-solid fa-ban')
@section('badge_text', '403 • ACCESS FORBIDDEN')

@section('code_gradient', 'linear-gradient(135deg, #ef4444 0%, #dc2626 50%, #b91c1c 100%)')
@section('icon_bg', 'rgba(239, 68, 68, 0.12)')
@section('icon_color', '#f87171')
@section('icon_border', 'rgba(239, 68, 68, 0.3)')

@section('icon')
    <i class="fa-solid fa-shield-halved"></i>
@endsection

@section('code', '403')
@section('title_bn', 'অ্যাক্সেস অনুমোদিত নয়')
@section('title_en', 'Forbidden / Access Denied')

@section('description')
    দুঃখিত, এই পেজ বা অ্যাডমিন/মডিউলে প্রবেশের জন্য আপনার পর্যাপ্ত অনুমতি নেই। সঠিক অ্যাকাউন্ট দিয়ে লগইন করুন অথবা গ্রাহক সেবায় যোগাযোগ করুন।
@endsection
