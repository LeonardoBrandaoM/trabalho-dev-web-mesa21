/*
 * js/jogo.js
 * Esse script não sabe as regras do 21 — ele só manda a ação que o jogador
 * escolheu (iniciar, pedir, parar) pro api/jogo.php e redesenha a tela com
 * o que o servidor respondeu. Quem decide cartas e resultado é sempre o
 * PHP; aqui é só interface.
 */

// Atalho curto pra document.getElementById, usado o tempo todo abaixo
const $ = id => document.getElementById(id);

// Envia a ação (em JSON) pro servidor e devolve a resposta já decodificada.
// Se o servidor responder um erro (ex.: aposta fora do limite), joga uma
// exception com a mensagem, pra quem chamou poder mostrar na tela.
async function chamarApi(dados) {
  const resp = await fetch('api/jogo.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(dados),
  });
  const json = await resp.json();
  if (!resp.ok) throw new Error(json.erro || 'Erro no servidor');
  return json;
}

// Transforma uma carta (ex.: {valor: 'A', naipe: '♥'}) no HTML dela.
// A carta "?" é a carta escondida do dealer: desenha só o verso listrado.
function cartaHtml(c) {
  if (c.valor === '?') return '<div class="carta virada"></div>';
  const vermelha = c.naipe === '♥' || c.naipe === '♦' ? 'vermelha' : '';
  return `<div class="carta ${vermelha}"><span>${c.valor}</span><span class="naipe">${c.naipe}</span><span class="text-end">${c.valor}</span></div>`;
}

// Atualiza toda a tela com o estado que veio do servidor: desenha as duas
// mãos, os pontos, troca o painel de aposta pelo painel de jogada enquanto
// a mão está rolando, e mostra a mensagem de resultado quando acaba.
function mostrar(estado) {
  $('mao-jogador').innerHTML = estado.jogador.map(cartaHtml).join('');
  $('mao-dealer').innerHTML = estado.dealer.map(cartaHtml).join('');
  $('pontos-jogador').textContent = estado.pontos_jogador;
  $('pontos-dealer').textContent = estado.pontos_dealer ?? '?';

  const emAndamento = !estado.fim;
  $('painel-jogada').classList.toggle('d-none', !emAndamento);
  $('painel-jogada').classList.toggle('d-flex', emAndamento);
  $('painel-aposta').classList.toggle('d-none', emAndamento);
  $('painel-aposta').classList.toggle('d-flex', !emAndamento);

  if (estado.fim) {
    const f = estado.fim;
    const textos = { 'vitoria': 'Você venceu!', 'derrota': 'Você perdeu.', 'empate': 'Empate.', '21 natural': '21 natural!' };
    const sinal = f.variacao > 0 ? '+' : '';
    $('mensagem').textContent = `${textos[f.resultado]} (${sinal}${f.variacao} fichas)`;
    $('saldo').textContent = f.saldo;
    $('btn-distribuir').textContent = 'Jogar de novo';
  } else {
    $('mensagem').textContent = '';
  }
}

// Junta chamarApi + mostrar num só lugar, e trata erro mostrando a
// mensagem no mesmo spot onde apareceria o resultado da mão.
async function acao(dados) {
  try {
    mostrar(await chamarApi(dados));
  } catch (e) {
    $('mensagem').textContent = e.message;
  }
}

// Os três botões da mesa, cada um mandando a ação correspondente
$('btn-distribuir').addEventListener('click', () => acao({ acao: 'iniciar', mesa_id: MESA_ID, aposta: Number($('aposta').value) }));
$('btn-pedir').addEventListener('click', () => acao({ acao: 'pedir' }));
$('btn-parar').addEventListener('click', () => acao({ acao: 'parar' }));

// Ao abrir a página, retoma uma mão que tenha ficado em andamento
// (por exemplo, se o jogador recarregou no meio do jogo)
chamarApi({ acao: 'estado' }).then(e => { if (!e.vazio) mostrar(e); }).catch(() => {});
