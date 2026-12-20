@extends('errors.layout')

@section('title', '500 - সার্ভার সমস্যা')

@section('glow_color', 'rgba(244, 63, 94, 0.18)')
@section('badge_bg', 'rgba(244, 63, 94, 0.15)')
@section('badge_color', '#fb7185')
@section('badge_border', 'rgba(244, 63, 94, 0.35)')
@section('badge_icon', 'fa-solid fa-server')
@section('badge_text', '500 • INTERNAL SERVER ERROR')

@section('code_gradient', 'linear-gradient(135deg, #fb7185 0%, #e11d48 50%, #be123c 100%)')
@section('icon_bg', 'rgba(244, 63, 94, 0.12)')
@section('icon_color', '#fb7185')
@section('icon_border', 'rgba(244, 63, 94, 0.3)')

@section('icon')
    <i class="fa-solid fa-triangle-exclamation"></i>
@endsection

@section('code', '500')
@section('title_bn', 'সার্ভারে সাময়িক সমস্যা দেখা দিয়েছে')
@section('title_en', 'Internal Server Error')

@section('description')
    আমাদের সার্ভারে একটি অপ্রত্যাশিত সমস্যা ঘটেছে। আমাদের টেকনিক্যাল টিম বিষয়টি পর্যবেক্ষণ করছে। অনুগ্রহ করে একটু পর পেজটি পুনরায় লোড করুন।
@endsection
