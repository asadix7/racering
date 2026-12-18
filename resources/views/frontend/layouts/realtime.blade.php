{{-- Public connection settings only. Never expose the application secret or internal API endpoint. --}}
@if(config('broadcasting.default') === 'pusher' && config('broadcasting.connections.pusher.key'))
    <script src="{{ asset('assets/js/pusher.min.js') }}"></script>
    <script>
        (function () {
            if (window.atoritRealtime) return;
            let connection = null;
            const key = @json(config('broadcasting.connections.pusher.key'));
            const options = Object.assign({
                cluster: @json(config('broadcasting.connections.pusher.options.cluster')),
                forceTLS: true,
                authEndpoint: @json(url('/broadcasting/auth')),
                auth: { headers: { 'X-CSRF-TOKEN': @json(csrf_token()) } }
            }, @json(config('broadcasting.connections.pusher.client')));
            window.atoritRealtime = {
                get: function () {
                    if (connection) return connection;
                    if (typeof window.Pusher !== 'function') return null;
                    try {
                        connection = new window.Pusher(key, options);
                        return connection;
                    } catch (error) {
                        return null;
                    }
                }
            };
        })();
    </script>
@endif
