import { beforeEach, expect, test, vi } from 'vitest';
import CarouselController from '../../assets/controllers/carousel_controller.js';
import PauseController from '../../assets/controllers/pause_controller.js';
import { find, mount } from './support.js';

const WIDTH = 300;
const scrollTo = vi.fn();

/** Trois avis de 300 px, un seul visible à la fois : jsdom ne mesure rien, les dimensions sont données. */
async function mountReviews(scrollLeft = 0) {
    vi.useFakeTimers();
    await mount(`
        <section data-controller="carousel pause">
            <ul data-carousel-target="track"><li></li><li></li><li></li></ul>
            <button data-action="carousel#previous" data-previous></button>
            <button data-action="carousel#next" data-next></button>
            <button data-pause-target="button" data-action="pause#toggle" data-pause></button>
        </section>`, { carousel: CarouselController, pause: PauseController });
    const track = find('ul');
    Object.defineProperties(track, { scrollLeft: { value: scrollLeft }, scrollWidth: { value: 3 * WIDTH }, clientWidth: { value: WIDTH } });
    [...track.children].forEach((review, index) => Object.defineProperty(review, 'offsetLeft', { value: index * WIDTH }));
    track.scrollTo = ({ left }) => scrollTo(left);
}

beforeEach(() => () => vi.useRealTimers());

test.each([
    ['next', 0, WIDTH],
    ['next', 2 * WIDTH, 0],
    ['previous', WIDTH, 0],
    ['previous', 0, 3 * WIDTH],
])('la flèche « %s », depuis %i, mène à %i', async (arrow, from, to) => {
    await mountReviews(from);

    find(`[data-${arrow}]`).click();

    expect(scrollTo).toHaveBeenLastCalledWith(to);
});

test('avance seul, sauf en pause', async () => {
    await mountReviews();

    vi.advanceTimersByTime(4000);
    expect(scrollTo).toHaveBeenCalledOnce();

    find('[data-pause]').click();
    expect(find('[data-pause]').getAttribute('aria-pressed')).toBe('true');
    vi.advanceTimersByTime(12000);
    expect(scrollTo).toHaveBeenCalledOnce();
});

test('n’avance pas seul quand l’appareil limite les animations', async () => {
    vi.spyOn(window, 'matchMedia').mockReturnValue({ matches: true });
    await mountReviews();

    vi.advanceTimersByTime(12000);

    expect(scrollTo).not.toHaveBeenCalled();
});
