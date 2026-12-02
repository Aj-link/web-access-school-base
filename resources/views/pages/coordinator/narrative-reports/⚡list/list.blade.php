<div>
    <div class="max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-5 sm:py-8">
        <x-portal.page-header title="Narrative Reports"
            subtitle="Reports your faculty write after using a facility. Note them, or return them if something needs fixing." />

        @include('partials.narrative-report-list', [
            'showRoute'      => 'coordinator.narrative-reports.show',
            'showDepartment' => false,
            'canReview'      => true,
        ])
    </div>
</div>
