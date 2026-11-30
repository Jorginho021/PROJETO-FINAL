const $ = (seletor) => document.querySelector(seletor);
const formReserva = $('#form-reserva');
const formQuadra = $('#form-quadra');
let reservaEditando = null; // id da reserva em edição (null = nova)
let quadraEditando = null;
let pedidoAgenda = 0;

// ---------- utilidades ----------
function avisar(texto, tipo = 'ok') {
  const aviso = $('#aviso');
  aviso.textContent = texto;
  aviso.className = tipo;
  aviso.hidden = !texto;
}

// Cria elementos usando textContent (evita injeção de HTML)
function elemento(tag, texto = '', classe = '') {
  const el = document.createElement(tag);
  el.textContent = texto;
  el.className = classe;
  return el;
}

function botao(texto, classe, aoClicar) {
  const b = elemento('button', texto, classe);
  b.type = 'button';
  b.addEventListener('click', () => executar(aoClicar));
  return b;
}

function cartao(titulo, detalhe, aoEditar, aoExcluir) {
  const item = elemento('div', '', 'cartao item');
  const info = elemento('div');
  info.append(elemento('strong', titulo), elemento('p', detalhe));
  const acoes = elemento('div', '', 'acoes');
  acoes.append(botao('Editar', 'secundario', aoEditar), botao('Excluir', 'perigo', aoExcluir));
  item.append(info, acoes);
  return item;
}

async function executar(acao) {
  avisar('');
  try {
    await acao();
  } catch (erro) {
    avisar(erro.message, 'erro');
  }
}

const doisDigitos = (n) => String(n).padStart(2, '0');
const paraData = (d) => `${d.getFullYear()}-${doisDigitos(d.getMonth() + 1)}-${doisDigitos(d.getDate())}`;
const paraHora = (d) => `${doisDigitos(d.getHours())}:${doisDigitos(d.getMinutes())}`;
const paraCampo = (iso) => `${paraData(new Date(iso))}T${paraHora(new Date(iso))}`;
const dinheiro = (v) => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

// ---------- quadras ----------
async function carregarQuadras() {
  const quadras = await quadrasApi.listar();

  const select = formReserva.quadraId;
  const escolhida = select.value;
  select.replaceChildren(new Option('Selecione...', ''));
  quadras.forEach((q) => {
    const opcao = new Option(q.ativa ? q.nome : `${q.nome} (indisponível)`, q.id);
    opcao.disabled = !q.ativa;
    select.add(opcao);
  });
  select.value = escolhida;

  const lista = $('#lista-quadras');
  lista.replaceChildren(...quadras.map((q) => cartao(
    q.nome,
    `${q.tipo} · ${dinheiro(q.precoHora)}/hora · ${q.ativa ? 'disponível' : 'indisponível'}`,
    () => editarQuadra(q.id),
    async () => {
      if (!confirm(`Excluir a quadra "${q.nome}"?`)) return;
      await quadrasApi.excluir(q.id);
      limparQuadra();
      await carregarQuadras();
      avisar('Quadra excluída.');
    },
  )));
  if (!quadras.length) lista.append(elemento('p', 'Nenhuma quadra cadastrada.'));
}

async function editarQuadra(id) {
  const q = await quadrasApi.buscar(id);
  quadraEditando = q.id;
  formQuadra.nome.value = q.nome;
  formQuadra.tipo.value = q.tipo;
  formQuadra.precoHora.value = Number(q.precoHora);
  formQuadra.ativa.checked = q.ativa;
  $('#titulo-quadra').textContent = 'Editar quadra';
  formQuadra.scrollIntoView({ behavior: 'smooth' });
}

function limparQuadra() {
  quadraEditando = null;
  formQuadra.reset();
  $('#titulo-quadra').textContent = 'Nova quadra';
}

// ---------- agenda ----------
// Retorna [começo, fim) do dia ou da semana (segunda a domingo)
function intervalo() {
  const de = new Date(`${$('#data').value}T00:00`);
  const semana = $('#periodo').value === 'semana';
  if (semana) de.setDate(de.getDate() - ((de.getDay() + 6) % 7));
  const ate = new Date(de);
  ate.setDate(ate.getDate() + (semana ? 7 : 1));
  return [de, ate];
}

async function carregarAgenda() {
  if (!$('#data').value) return;
  const pedido = ++pedidoAgenda;
  const [de, ate] = intervalo();
  const filtro = '?' + new URLSearchParams({ de: de.toISOString(), ate: ate.toISOString() });
  const reservas = await reservasApi.listar(filtro);
  if (pedido !== pedidoAgenda) return; // chegou uma resposta antiga

  const lista = $('#lista-reservas');
  lista.replaceChildren();
  reservas.sort((a, b) => new Date(a.inicio) - new Date(b.inicio));

  let diaAtual = '';
  reservas.forEach((r) => {
    const inicio = new Date(r.inicio);
    const dia = inicio.toLocaleDateString('pt-BR', { weekday: 'long', day: '2-digit', month: '2-digit' });
    if (dia !== diaAtual) {
      diaAtual = dia;
      lista.append(elemento('h3', dia));
    }
    lista.append(cartao(
      `${paraHora(inicio)} – ${paraHora(new Date(r.fim))} · ${r.quadra?.nome ?? 'Quadra ' + r.quadraId}`,
      `${r.nomeCliente} · ${r.telefone}`,
      () => editarReserva(r.id),
      async () => {
        if (!confirm(`Excluir a reserva de ${r.nomeCliente}?`)) return;
        await reservasApi.excluir(r.id);
        limparReserva();
        await carregarAgenda();
        avisar('Reserva excluída.');
      },
    ));
  });
  if (!reservas.length) lista.append(elemento('p', 'Nenhuma reserva neste período.'));
}

async function editarReserva(id) {
  const r = await reservasApi.buscar(id);
  reservaEditando = r.id;
  formReserva.quadraId.value = r.quadraId;
  formReserva.nomeCliente.value = r.nomeCliente;
  formReserva.telefone.value = r.telefone;
  formReserva.inicio.value = paraCampo(r.inicio);
  formReserva.fim.value = paraCampo(r.fim);
  $('#titulo-reserva').textContent = 'Editar reserva';
  formReserva.scrollIntoView({ behavior: 'smooth' });
}

function limparReserva() {
  reservaEditando = null;
  formReserva.reset();
  $('#titulo-reserva').textContent = 'Nova reserva';
}

// ---------- eventos ----------
function aoEnviar(form, acao) {
  form.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    const enviar = form.querySelector('[type=submit]');
    enviar.disabled = true; // evita clique duplo
    await executar(acao);
    enviar.disabled = false;
  });
}

aoEnviar(formQuadra, async () => {
  const dados = {
    nome: formQuadra.nome.value.trim(),
    tipo: formQuadra.tipo.value,
    precoHora: Number(formQuadra.precoHora.value),
    ativa: formQuadra.ativa.checked,
  };
  if (quadraEditando) await quadrasApi.alterar(quadraEditando, dados);
  else await quadrasApi.criar(dados);
  limparQuadra();
  await carregarQuadras();
  await carregarAgenda();
  avisar('Quadra salva.');
});

aoEnviar(formReserva, async () => {
  const inicio = new Date(formReserva.inicio.value);
  const fim = new Date(formReserva.fim.value);
  if (fim <= inicio) throw new Error('O fim deve ser depois do início.');

  const dados = {
    quadraId: Number(formReserva.quadraId.value),
    nomeCliente: formReserva.nomeCliente.value.trim(),
    telefone: formReserva.telefone.value.trim(),
    inicio: inicio.toISOString(),
    fim: fim.toISOString(),
  };
  if (reservaEditando) await reservasApi.alterar(reservaEditando, dados);
  else await reservasApi.criar(dados);
  limparReserva();
  $('#data').value = paraData(inicio); // mostra o dia reservado
  await carregarAgenda();
  avisar('Reserva salva.');
});

formQuadra.querySelector('[data-cancelar]').addEventListener('click', limparQuadra);
formReserva.querySelector('[data-cancelar]').addEventListener('click', limparReserva);
$('#data').addEventListener('change', () => executar(carregarAgenda));
$('#periodo').addEventListener('change', () => executar(carregarAgenda));

document.querySelectorAll('nav button').forEach((b) => {
  b.addEventListener('click', () => {
    avisar('');
    document.querySelectorAll('nav button').forEach((x) => x.classList.toggle('ativo', x === b));
    $('#tela-agenda').hidden = b.dataset.tela !== 'agenda';
    $('#tela-quadras').hidden = b.dataset.tela !== 'quadras';
  });
});

// ---------- início ----------
$('#data').value = paraData(new Date());
executar(async () => {
  await carregarQuadras();
  await carregarAgenda();
});
document.querySelector('#modo-demo').hidden = Boolean(API_URL);
