/*
  CAMADA DE API
  Centraliza as requisições. Assim, o restante do sistema não precisa
  saber se os dados vêm do servidor ou do modo demonstração.
*/
async function requisitar(caminho, metodo = "GET", corpo) {
  if (!API_URL) return requisitarDemo(caminho, metodo, corpo);

  let resposta;
  try {
    resposta = await fetch(API_URL + caminho, {
      method: metodo,
      headers: corpo ? { "Content-Type": "application/json" } : {},
      body: corpo ? JSON.stringify(corpo) : undefined
    });
  } catch {
    throw new Error("Não foi possível conectar à API. Verifique sua conexão e o servidor.");
  }

  if (resposta.status === 204) return null;
  const dados = await resposta.json().catch(() => null);
  if (!resposta.ok) throw new Error(dados?.message || `Erro na comunicação: ${resposta.status}.`);
  return dados;
}

function criarRecurso(base) {
  return {
    listar: (filtro = "") => requisitar(base + filtro),
    buscar: id => requisitar(`${base}/${id}`),
    criar: dados => requisitar(base, "POST", dados),
    alterar: (id, dados) => requisitar(`${base}/${id}`, "PATCH", dados),
    excluir: id => requisitar(`${base}/${id}`, "DELETE")
  };
}

const quadrasApi = criarRecurso("/quadras");
const reservasApi = criarRecurso("/reservas");
