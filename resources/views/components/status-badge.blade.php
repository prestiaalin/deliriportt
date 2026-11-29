@props(['status'])
<span class="badge-status st-{{ \App\Support\LogbookStatus::badge($status) }}">
    <i class="bi {{ \App\Support\LogbookStatus::icon($status) }}"></i>{{ \App\Support\LogbookStatus::label($status) }}
</span>
