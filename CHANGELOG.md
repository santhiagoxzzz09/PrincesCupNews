# Alterações desta edição

## Personalização, atividade, partidas e recuperação — 27/09/2026

- Aplicadas as cinco melhorias da nova etapa.
- Recuperação com PHPMailer/SMTP, tokens únicos, limites de pedidos e revogação de sessões.
- Migração aditiva para recuperação e instruções completas de configuração.
- Revisão de componentes, foco de teclado, estados vazios e telas de celular.

## Comentários e favorito — 27/09/2026

- Comentários com login obrigatório, aprovação administrativa e exclusão pelo autor.
- Um time favorito por usuário, com posição e próximo jogo no perfil.
- Retorno seguro ao conteúdo depois de login/cadastro.
- Atualização aditiva e repetível do banco, com atalho ATUALIZAR_PROJETO.bat.
- Ajuste da largura da notícia no celular.


## Correção de login e perfil

- Migração automática restrita ao hash defeituoso da conta demo do SQL original.
- Senhas personalizadas e administradores inativos preservados.
- Seleção de tipo de login enviada pelo próprio formulário, sem depender de JavaScript.
- Tipo Administrador preservado após erro e pré-selecionado nos links de acesso administrativo.
- Avatar com foto ou ícone e menu de perfil no cabeçalho.
- Atalho CONFIGURAR_ADMIN.bat para manutenção local da conta.

## Revisão anterior

- Banner inicial menor, com próximo confronto vindo do banco.
- Identidade verde/dourada preservada, tipografia ajustada e contraste do menu/rodapé corrigido.
- Bootstrap e ícones locais para demonstração offline.
- Regras de partidas e eventos concentradas em uma camada compartilhada.
- Placar validado; participante e limite de gols conferidos no servidor.
- Gol contra separado da artilharia individual.
- Totais gerais calculados pelos resultados finalizados.
- Estatísticas sem partida finalizada excluídas dos rankings públicos.
- Exclusão de partida e seus eventos dentro da mesma transação.
- Classificação unificada; retirada a edição manual concorrente.
- Permissões de super, editor e moderador aplicadas no painel.
- Removidos a recuperação administrativa pelo navegador e os dados de demonstração da tela de login.
- Ferramenta local para criar/recuperar administrador.
- Sanitização do HTML das notícias na gravação e na exibição.
- Tokens CSRF emitidos pelo servidor nos formulários administrativos.
- Configuração central de sessão e fuso horário.
- Nomes de arquivos existentes obtidos do banco, sem confiar nos campos ocultos de formulário.
- Desativação de atleta preserva seu histórico.
- Formulários reabertos com dados e mensagem após erro de validação.
- Código reformatado e estrutura compartilhada para classificação e usuários administrativos.
- SQL inicial sem exclusão do banco; rotina de atualização que preserva cadastros.
- Exemplos com 8 equipes, 48 jogadores e atribuição dos 17 gols dos placares.
- Documentação técnica, roteiro de apresentação e relatório de testes.
