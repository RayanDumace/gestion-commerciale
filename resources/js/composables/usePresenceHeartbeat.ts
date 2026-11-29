import axiosInstance from '@/lib/axios';
import { usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted, watch } from 'vue';

export function usePresenceHeartbeat() {
    const page = usePage();
    let timer: ReturnType<typeof setInterval> | undefined;
    let stopWatching: (() => void) | undefined;
    let request: AbortController | undefined;

    function stop() {
        clearInterval(timer);
        request?.abort();
        request = undefined;
    }

    async function heartbeat() {
        if (request || !page.props.auth?.user) return;

        const controller = new AbortController();
        request = controller;
        try {
            await axiosInstance.post(
                '/api/presence',
                {},
                {
                    signal: controller.signal,
                    timeout: 10000,
                    headers: { Accept: 'application/json' },
                },
            );
        } catch (error: any) {
            if ([401, 419].includes(error.response?.status)) stop();
        } finally {
            if (request === controller) request = undefined;
        }
    }

    onMounted(() => {
        stopWatching = watch(
            () => page.props.auth?.user?.id,
            (userId) => {
                stop();
                if (userId) {
                    void heartbeat();
                    timer = setInterval(heartbeat, 30000);
                }
            },
            { immediate: true },
        );
        window.addEventListener('online', heartbeat);
    });

    onUnmounted(() => {
        stopWatching?.();
        stop();
        window.removeEventListener('online', heartbeat);
    });
}
