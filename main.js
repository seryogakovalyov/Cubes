let maxVerticalShift = 0;

window.addEventListener('load', () => {
    if (fallen && typeof fallen === 'object') {
        animateVertical();
    }
    if (move && typeof move === 'object') {
        const delay = maxVerticalShift * 200 + 200;
        window.setTimeout(animateHorizontal, delay);
    }
});

function animateVertical() {
    for (let i = 1; i <= height; i++) {
        if (fallen[i] && typeof fallen[i] === 'object') {
            const elems = document.getElementsByClassName('cell' + i);
            const keys = Object.keys(fallen[i]);
            keys.sort((a, b) => a - b);
            keys.forEach((key, index) => {
                const targetRow = Number(fallen[i][key]);
                const fromRow = Number(key);
                const delta = targetRow - fromRow;
                const distance = Math.abs(delta);
                const element = elems[index];
                if (!element) {
                    return;
                }
                element.style.transition = `transform ${0.2 * distance}s linear`;
                element.style.transform = `translate(0, ${36 * delta}px)`;
                element.setAttribute('href', `?i=${targetRow}&j=${i}`);
                if (maxVerticalShift < distance) {
                    maxVerticalShift = distance;
                }
            });
        }
    }
}

function animateHorizontal() {
    for (let i = 1; i <= height; i++) {
        if (move[i] && typeof move[i] === 'object') {
            const elems = document.getElementsByClassName('cell' + i);
            const keys = Object.keys(move[i]);
            keys.sort((a, b) => a - b);
            keys.forEach((key, index) => {
                const targetColumn = Number(move[i][key]);
                const fromColumn = Number(key);
                const delta = targetColumn - fromColumn;
                const element = elems[index];
                if (!element) {
                    return;
                }
                const translateY = readTranslateY(element);
                element.style.transition = `transform ${0.2 * Math.abs(delta)}s linear`;
                element.style.transform = `translate(${36 * delta}px, ${translateY}px)`;
                element.setAttribute('href', `?i=${fromColumn}&j=${i + delta}`);
            });
        }
    }
}

function readTranslateY(element) {
    const style = window.getComputedStyle(element);
    const transform = style.transform;
    if (transform && transform !== 'none') {
        const matched = transform.match(/matrix\(([^)]+)\)/);
        if (matched && matched[1]) {
            const values = matched[1].split(',').map((value) => value.trim());
            const y = values.pop();
            const numeric = Number.parseFloat(y);
            if (!Number.isNaN(numeric)) {
                return numeric;
            }
        }
    }
    return 0;
}