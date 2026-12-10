@if (session("message"))
    <section>
        <div class="alert alert-primary" role="alert">
            <p>{{ session("message") }}</p>
        </div>
    </section>
@endif