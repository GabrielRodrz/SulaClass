# Como Gerar o APK do SulaClass

Você possui **duas formas** de usar o sistema como aplicativo no celular Android:

---

## Opção 1: PWA (Sem precisar compilar - Já Ativo!) ⚡
O seu site agora é um **Progressive Web App (PWA)** nativo.
1. No seu celular Android conectado à mesma rede Wi-Fi, abra o **Google Chrome**.
2. Digite o endereço: `http://10.0.0.161/Sala de Aula`
3. O Chrome exibirá automaticamente uma barra inferior com o botão **"Instalar Aplicativo"** (ou você pode tocar nos 3 pontinhos do Chrome e selecionar **"Instalar aplicativo"** / **"Adicionar à tela inicial"**).
4. O app será instalado no seu celular com o **ícone oficial do Brasão UEMASUL**.
5. Ele abre em tela cheia (sem barra de URL do navegador), com o mesmo visual de um app nativo, e atualiza sozinho sempre que você alterar os arquivos PHP/CSS do site!

---

## Opção 2: Gerar o arquivo `.apk` Real no Android Studio 📱
Criamos o projeto Android completo na pasta `/Applications/MAMP/htdocs/Sala de Aula/android`.

### Passo a passo para gerar o APK:
1. Abra o **Android Studio** (que já está instalado no seu Mac em `/Applications/Android Studio.app`).
2. Na tela inicial do Android Studio, clique em **Open** (Abrir).
3. Selecione a pasta:
   `/Applications/MAMP/htdocs/Sala de Aula/android`
4. Aguarde o Android Studio sincronizar os arquivos (leva menos de 1 minuto na primeira vez).
5. No menu superior do Android Studio, clique em:
   **Build > Build Bundle(s) / APK(s) > Build APK(s)**
6. Quando o processo terminar, aparecerá uma notificação no canto inferior direito com o link **"locate"**. Clique nele!
7. O arquivo pronto **`app-debug.apk`** estará na pasta:
   `android/app/build/outputs/apk/debug/app-debug.apk`

---

### Como alterar a URL do site no APK quando mudar de rede ou colocar na internet:
Se você mudar de Wi-Fi ou publicar o site em um domínio oficial (ex: `https://saladeaula.uemasul.edu.br`), basta alterar a linha da URL no arquivo:
- `android/app/src/main/res/values/strings.xml`:
  ```xml
  <string name="app_url">http://NOVO_IP_OU_DOMINIO/Sala%20de%20Aula</string>
  ```
E clicar novamente em **Build > Build APK(s)**.

---

### Recursos Nativos incluídos no App Android:
- **Suporte a Upload:** Permite aos alunos e professores anexar PDFs, documentos e fotos da câmera nas atividades.
- **Puxar para Atualizar (Swipe to Refresh):** Puxar o topo da tela para baixo recarrega o conteúdo com animação nas cores UEMASUL.
- **Download Nativo:** Baixa arquivos e relatórios direto para a pasta Downloads do Android com notificação do sistema.
- **Botão Voltar Inteligente:** O botão voltar do Android volta na navegação das abas da turma em vez de fechar o app.
- **Barra de Status Personalizada:** Topo do celular no tom Azul UEMASUL (`#26247B`).

