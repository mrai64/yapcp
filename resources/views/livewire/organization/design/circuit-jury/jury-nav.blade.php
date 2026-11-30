@props(['contest'])

<div>
    <x-yapcp.header-link 
        txt="Listed" 
        url="{{ route('organization.design.circuit-jury.listed', ['contest' => $contest]) }}" />
</div>