@props(['recipe'])

<x-status-badge :status="$recipe->status" {{ $attributes }} />
