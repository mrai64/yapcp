@props(['contest'])

<div>
    <x-yapcp.header-link 
        txt="Award List" 
        url="{{ route('organization.design.circuit-award.listed', ['contest' => $contest]) }}" />
    <x-yapcp.header-link 
        txt="Add Award" 
        url="{{ route('organization.design.circuit-award.add', ['contest' => $contest]) }}" />
</div>
