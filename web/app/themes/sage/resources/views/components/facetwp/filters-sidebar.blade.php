@props([
    'facets' => [],
])

@php
	[$searchFacets, $filterFacets] = collect($facets)->partition(fn($facet) => 'search' === (FWP()->helper->get_facet_by_name($facet['name'])['type'] ?? ''));
@endphp

@if (!empty($facets))
	<a class="is-button on-focus-visible" href="#js-brave-facetwp-template-view">
		Sla filters over
	</a>

	<div
		class="lg:bg-(--filters-sidebar-bg-color) lg:rounded-(--filters-sidebar-radius) lg:p-(--filters-sidebar-padding) lg:shadow-(--filters-sidebar-shadow) flex flex-col gap-8">
		<h2 class="sr-only">Filters</h2>
		<x-facetwp.filters :facets="$searchFacets->all()" />

		@if ($filterFacets->isNotEmpty())
			<x-facetwp.mobile-filters :facets="$filterFacets->all()" />
		@endif

		<div class="hidden flex-col gap-8 lg:flex">
			<x-facetwp.filters :facets="$filterFacets->all()" />
			<x-facetwp.reset-button />
		</div>
	</div>
@endif
