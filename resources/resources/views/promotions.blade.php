@extends('layouts.app')

@section('content')
<style>
    .promo-container {
        padding: 15px;
        max-width: 500px;
        margin: 0 auto;
    }

    .page-title {
        font-size: 20px;
        font-weight: bold;
        color: #111;
        margin-bottom: 15px;
        text-align: center;
        text-shadow: 0 1px 2px rgba(255, 255, 255, 0.5);
    }

    .promo-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .promo-card {
        background: linear-gradient(145deg, #1c1c1c, #0a0a0a);
        border: 2px solid #ffd700;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5), inset 0 1px 3px rgba(255, 255, 255, 0.3);
    }

    .promo-image-box {
        width: 100%;
        height: 180px;
        background: #222;
        overflow: hidden;
        position: relative;
    }

    .promo-image-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .promo-content {
        padding: 15px;
    }

    .promo-title {
        font-size: 16px;
        font-weight: bold;
        color: #ffd700;
        margin-bottom: 8px;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.6);
    }

    .promo-desc {
        font-size: 13px;
        color: #ccc;
        line-height: 1.5;
        margin-bottom: 12px;
    }

    .promo-btn {
        display: inline-block;
        width: 100%;
        background: linear-gradient(145deg, #ff9900, #ff5500);
        color: #fff;
        border: 1.5px solid #ffd700;
        padding: 10px;
        border-radius: 10px;
        font-weight: bold;
        font-size: 13px;
        text-align: center;
        text-decoration: none;
        box-shadow: 0 5px 12px rgba(255, 128, 8, 0.4), inset 0 2px 3px rgba(255, 255, 255, 0.4);
    }
</style>

<div class="promo-container">
    <div class="page-title">{{ ($locale ?? 'bn') == 'bn' ? 'সকল প্রমোশন ও অফার' : 'All Promotions & Offers' }}</div>

    <div class="promo-list">
        @foreach($promotions as $promo)
            <div class="promo-card">
                <div class="promo-image-box">
                    <img src="{{ $promo->banner_url }}" alt="{{ $promo->title_bn }}">
                </div>
                <div class="promo-content">
                    <div class="promo-title">{{ ($locale ?? 'bn') == 'bn' ? $promo->title_bn : $promo->title_en }}</div>
                    <div class="promo-desc">{{ ($locale ?? 'bn') == 'bn' ? $promo->desc_bn : $promo->desc_en }}</div>
                    <a href="{{ $promo->link_url }}" class="promo-btn">{{ ($locale ?? 'bn') == 'bn' ? $promo->button_text_bn : $promo->button_text_en }}</a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
