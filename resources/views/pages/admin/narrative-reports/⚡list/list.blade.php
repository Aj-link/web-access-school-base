<div>
    <div class="max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-5 sm:py-8">
        <x-portal.page-header title="Narrative Reports"
            subtitle="What happened during each facility reservation, written by the faculty and noted by their Program Head." />

        @include('partials.narrative-report-list', [
            'showRoute'      => 'admin.narrative-reports.show',
            'showDepartment' => true,
            'canReview'      => false,
            'departments'    => $this->departments,
        ])
    </div>
</div>
