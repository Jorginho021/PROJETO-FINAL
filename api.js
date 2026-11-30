// Todas as chamadas à API passam por aqui.
async function requisitar(caminho, metodo = 'GET', corpo) {
  if (!API_URL) return requisitarDemo(caminho, metodo, corpo);
  let resposta;
  try {
    resposta = await fetch(API_URL + caminho, {
      method: metodo,
      headers: corpo ? { 'Content-Type': 'application/json' } : {},
      body: corpo ? JSON.stringify(corpo) : undefined,
    });
  } catch {
    throw new Error('Não foi possível conectar à API. No plano grátis ela pode demorar cerca de 1 minuto para acordar.');
  }
  if (resposta.status === 204) return null;

  const dados = await resposta.json().catch(() => null);
  if (!resposta.ok) {
    const mensagem = dados?.message ?? `Erro ${resposta.status}`;
    throw new Error([].concat(mensagem).join('\n'));
  }
  return dados;
}

function criarRecurso(base) {
  return {
    listar: (filtro = '') => requisitar(base + filtro),
    buscar: (id) => requisitar(`${base}/${id}`),
    criar: (dados) => requisitar(base, 'POST', dados),
    alterar: (id, dados) => requisitar(`${base}/${id}`, 'PATCH', dados),
    excluir: (id) => requisitar(`${base}/${id}`, 'DELETE'),
  };
}

const quadrasApi = criarRecurso('/quadras');
const reservasApi = criarRecurso('/reservas');
