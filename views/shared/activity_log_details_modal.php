<div class="activity-details-overlay" id="activity-details-modal" hidden>
    <div class="activity-details-card" role="dialog" aria-modal="true" aria-labelledby="activity-details-title">
        <div class="activity-details-header">
            <h2 id="activity-details-title">Activity details</h2>
            <button type="button" class="activity-details-close" id="activity-details-close" aria-label="Close details">&times;</button>
        </div>
        <div class="activity-details-content">
            <section>
                <h3>Description</h3>
                <p id="activity-details-description"></p>
            </section>
            <section id="activity-details-reason-section" hidden>
                <h3>Reason</h3>
                <p id="activity-details-reason"></p>
            </section>
            <section id="activity-details-proof-section" hidden>
                <h3>Proof or evidence</h3>
                <p id="activity-details-proof-name"></p>
                <img id="activity-details-proof-image" alt="Attached evidence preview" hidden>
                <iframe id="activity-details-proof-pdf" title="Attached evidence PDF" hidden></iframe>
                <a id="activity-details-proof-link" target="_blank" rel="noopener noreferrer">Open evidence in a new tab</a>
            </section>
        </div>
        <div class="activity-details-actions">
            <button type="button" class="activity-details-done" id="activity-details-done">Close</button>
        </div>
    </div>
</div>
