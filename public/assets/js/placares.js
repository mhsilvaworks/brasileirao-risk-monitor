const formularioPlacares = document.querySelector('#calculadora-placares');

if (formularioPlacares) {
    const jogos = formularioPlacares.querySelectorAll('tbody tr');
    const totalPontos = formularioPlacares.querySelector('#placares-pontos');
    const saldoGols = formularioPlacares.querySelector('#placares-saldo');
    const percentual = formularioPlacares.querySelector('#placares-aproveitamento');
    const formatoPercentual = new Intl.NumberFormat('pt-BR', {
        style: 'percent',
        minimumFractionDigits: 1,
        maximumFractionDigits: 1
    });

    function calcularPlacares() {
        let pontos = 0;
        let saldo = 0;
        let jogosCompletos = 0;

        for (const jogo of jogos) {
            const campoTime = jogo.querySelector('[data-gols-time]');
            const campoAdversario = jogo.querySelector('[data-gols-adversario]');
            const resultado = jogo.querySelector('[data-resultado]');
            const golsTime = campoTime.valueAsNumber;
            const golsAdversario = campoAdversario.valueAsNumber;

            if (!campoTime.validity.valid || !campoAdversario.validity.valid) {
                resultado.textContent = 'Inválido';
                continue;
            }
            if (Number.isNaN(golsTime) || Number.isNaN(golsAdversario)) {
                resultado.textContent = '—';
                continue;
            }

            jogosCompletos++;
            saldo += golsTime - golsAdversario;

            if (golsTime > golsAdversario) {
                pontos += 3;
                resultado.textContent = 'Vitória';
            } else if (golsTime === golsAdversario) {
                pontos += 1;
                resultado.textContent = 'Empate';
            } else {
                resultado.textContent = 'Derrota';
            }
        }

        totalPontos.textContent = pontos;
        saldoGols.textContent = saldo;
        percentual.textContent = jogosCompletos > 0
            ? formatoPercentual.format(pontos / (jogosCompletos * 3))
            : '—';
    }

    formularioPlacares.addEventListener('input', calcularPlacares);
    formularioPlacares.addEventListener('submit', (evento) => evento.preventDefault());
    calcularPlacares();
}
