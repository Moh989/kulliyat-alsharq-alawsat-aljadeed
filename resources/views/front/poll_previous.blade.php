@extends('front.layout.app')
@php $current_short_name=session('session_short_name',$global_short_name); $isEnglish=$current_short_name==='en'; @endphp
@section('page_title',PREVIOUS_POLLS.' | '.$global_web_name)
@section('main_content')
@include('front.partials.page-heading',['title'=>PREVIOUS_POLLS])
<section class="meuc-section"><div class="meuc-container meuc-reading-layout">
    @php $pastPolls = collect($online_poll_data)->slice(1); @endphp
    @forelse($pastPolls as $item)
        @php
            $total_vote = $item->yes_vote + $item->no_vote;
            $total_yes_percentage = $total_vote ? (int) ceil(($item->yes_vote * 100) / $total_vote) : 0;
            $total_no_percentage = $total_vote ? (int) ceil(($item->no_vote * 100) / $total_vote) : 0;
        @endphp
        <article class="meuc-poll">
            <h2>{{ $item->question }}</h2>
            <div class="meuc-poll-meta"><span><b>{{ POLL_DATE }}</b> <time datetime="{{ \Carbon\Carbon::parse($item->created_at)->format('Y-m-d') }}">{{ \Carbon\Carbon::parse($item->created_at)->format('d / m / Y') }}</time></span><span><b>{{ TOTAL_VOTES }}</b> {{ $total_vote }}</span></div>
            <div class="meuc-poll-row"><span>{{ YES }} ({{ $item->yes_vote }})</span><div class="meuc-poll-bar" role="progressbar" aria-valuenow="{{ $total_yes_percentage }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $total_yes_percentage }}%"></span></div><output>{{ $total_yes_percentage }}%</output></div>
            <div class="meuc-poll-row"><span>{{ NO }} ({{ $item->no_vote }})</span><div class="meuc-poll-bar is-no" role="progressbar" aria-valuenow="{{ $total_no_percentage }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $total_no_percentage }}%"></span></div><output>{{ $total_no_percentage }}%</output></div>
        </article>
    @empty
        <div class="meuc-empty"><i class="fas fa-poll" aria-hidden="true"></i><p>{{ $isEnglish ? 'There are no previous polls yet.' : 'لا توجد استطلاعات سابقة حالياً.' }}</p></div>
    @endforelse
</div></section>
@endsection
