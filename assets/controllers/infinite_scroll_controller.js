import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['status', 'retryButton'];
    static values = { url: String };

    connect() {
        this.isLoading = false;
        this.observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    this.loadNextPage();
                }
            },
            { rootMargin: '400px' },
        );

        this.observer.observe(this.element);
    }

    disconnect() {
        this.observer?.disconnect();
    }

    async loadNextPage() {
        if (this.isLoading || !this.urlValue) {
            return;
        }

        this.isLoading = true;
        this.observer.unobserve(this.element);
        this.retryButtonTarget.classList.add('d-none');
        this.statusTarget.textContent = 'Chargement des jeux…';

        try {
            const response = await fetch(this.urlValue, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error(`Request failed with status ${response.status}`);
            }

            const cards = await response.text();
            document.getElementById('game-list').insertAdjacentHTML('beforeend', cards);

            this.urlValue = response.headers.get('X-Next-Url') ?? '';
            if (!this.urlValue) {
                this.statusTarget.textContent = 'Tous les jeux sont affichés.';
                this.isLoading = false;
                return;
            }

            this.statusTarget.textContent = 'Défile vers le bas pour charger la suite…';
            this.observer.observe(this.element);
        } catch (error) {
            this.statusTarget.textContent = 'Le chargement a échoué.';
            this.retryButtonTarget.classList.remove('d-none');
        } finally {
            this.isLoading = false;
        }
    }

    retry() {
        this.retryButtonTarget.classList.add('d-none');
        this.statusTarget.textContent = 'Défile vers le bas pour réessayer…';
        this.observer.observe(this.element);
    }
}
