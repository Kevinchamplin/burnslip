<?php
declare(strict_types=1);
require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
ot_security_headers();

$faq = [
    'Can the AI see my password?' =>
        'Not with the connector. It gives you a BurnSlip page, and you enter the password there in your own browser. The tool for your own computer does not show the secret to the AI either, but the AI does get the link, so it could open it. Use the connector when you would rather not rely on it behaving.',
    'Can I ask ChatGPT, Claude or Grok to send a password?' =>
        'Yes. Connect BurnSlip once, then ask it to share a password securely. It replies with a page where you enter the password and get a link that opens once.',
    'Does it cost anything?' =>
        'No. BurnSlip is free and needs no account or key. Your AI app may need a paid plan to add connectors.',
];

ot_head(
    'Use BurnSlip with Claude, ChatGPT, Grok and other AI assistants',
    'Let your AI assistant share a password safely. Connect BurnSlip once, and it sends a one-time link without ever seeing the secret. Free, no account.',
    ['path' => '/ai', 'image' => 'og-ai.png', 'imageAlt' => 'BurnSlip. Your AI can share it without seeing it.']
);
ot_jsonld([ot_faq_node($faq, '/ai')]);
ot_nav('ai');

$cmd = function (string $text, string $label): string {
    return '<div class="cmd"><code>' . htmlspecialchars($text) . '</code>'
        . '<button type="button" class="cmd-copy" data-copy="' . htmlspecialchars($text, ENT_QUOTES) . '" aria-label="Copy ' . htmlspecialchars($label, ENT_QUOTES) . '">Copy</button></div>';
};
$address = OT_BASE_URL . '/mcp';
$local   = 'npx -y github:Kevinchamplin/burnslip#v1.0.1';
?>
  <main id="main">
    <section class="hero-band">
      <div class="wrap ai-hero">
        <div>
          <h1>Your AI can share it without seeing it.</h1>
          <p class="lede">Connect BurnSlip to the assistant you already use. Ask it to send a password, and it hands you a private page to do it on.</p>
          <a class="btn btn-lg btn-primary" href="#connect">Connect your assistant</a>
        </div>
        <div class="card slip talk" role="img" aria-label="Example conversation. You ask your assistant to send Dana the staging password. It asks you not to paste it, and gives you a BurnSlip page instead.">
          <p class="talk-who">You</p>
          <p class="talk-you">Send Dana the staging password.</p>
          <p class="talk-who">Your assistant</p>
          <p>No need to paste it here. Enter it on this page, then send Dana the link it gives you:</p>
          <p class="talk-link">burnslip.com/#expires=1h</p>
        </div>
      </div>
    </section>

    <div class="wrap docs-grid" id="connect">
      <nav class="toc" aria-label="On this page">
        <a href="#address">The address</a>
        <a href="#claude">Claude</a>
        <a href="#chatgpt">ChatGPT</a>
        <a href="#grok">Grok</a>
        <a href="#gemini">Gemini CLI</a>
        <a href="#coding">Coding tools</a>
        <a href="#ask">What to ask</a>
        <a href="#local">On your own computer</a>
        <a href="#sees">What the AI sees</a>
        <a href="#trouble">If it isn&rsquo;t working</a>
      </nav>
      <article class="prose">
        <h2 id="address">One address works everywhere</h2>
        <p>Any assistant that accepts a custom connector or MCP server can use this one. There&rsquo;s nothing to sign in to.</p>
        <?= $cmd($address, 'the connector address') ?>


        <h2 id="claude">Claude</h2>
        <ol>
          <li>Open <a href="https://claude.ai/customize/connectors" rel="noopener">claude.ai/customize/connectors</a>.</li>
          <li>Choose <strong>Add</strong>, then <strong>Add custom connector</strong>.</li>
          <li>Paste the address above and choose <strong>Continue</strong>.</li>
          <li>Under Sign-in method choose <strong>No sign-in</strong>, then <strong>Add</strong>.</li>
        </ol>
        <p>Works on every plan. The free plan allows one custom connector. On Team and Enterprise, an owner adds it in Organization settings first.</p>

        <h2 id="chatgpt">ChatGPT</h2>
        <ol>
          <li>Open <a href="https://chatgpt.com/plugins" rel="noopener">chatgpt.com/plugins</a> on a computer.</li>
          <li>Choose the plus button, then <strong>Add custom MCP server</strong>.</li>
          <li>Name it BurnSlip and paste the address above as the Server URL.</li>
          <li>Set authentication to <strong>No authentication</strong>, accept the notice and choose <strong>Create as a plugin</strong>.</li>
          <li>Install it, start a new chat, type <code>@</code> and pick BurnSlip.</li>
        </ol>
        <p>OpenAI lists this for Business, Enterprise and Edu workspaces, where an admin may need to allow it.</p>

        <h2 id="grok">Grok</h2>
        <ol>
          <li>Open <a href="https://grok.com/connectors" rel="noopener">grok.com/connectors</a>.</li>
          <li>Choose <strong>New Connector</strong>, then <strong>Custom</strong>.</li>
          <li>Paste the address above.</li>
        </ol>

        <h2 id="gemini">Gemini CLI</h2>
        <p>Run this once in a terminal:</p>
        <?= $cmd("gemini mcp add --scope user --transport http burnslip $address", 'the Gemini CLI command') ?>


        <h2 id="coding">Coding tools</h2>
        <p>Claude Code: add the BurnSlip plugin. It brings the connector and guidance for handling secrets safely. Run these two commands:</p>
        <?= $cmd('claude plugin marketplace add Kevinchamplin/burnslip', 'the first Claude Code command') ?>

        <?= $cmd('claude plugin install burnslip@burnslip', 'the second Claude Code command') ?>

        <p>Or add only the connector:</p>
        <?= $cmd("claude mcp add --scope user --transport http burnslip $address", 'the Claude Code connector command') ?>

        <p>Codex:</p>
        <?= $cmd("codex mcp add burnslip --url $address", 'the Codex command') ?>

        <p>VS Code: run <strong>MCP: Add Server</strong> from the command palette, choose <strong>HTTP</strong> and paste the address.</p>

        <h2 id="ask">What to ask</h2>
        <ul class="asks">
          <li>&ldquo;Help me send my accountant a password securely.&rdquo;</li>
          <li>&ldquo;Make a strong password for the new hire and let me send it as a one-time link.&rdquo;</li>
          <li>&ldquo;I need to get an API key from a client. What&rsquo;s the safe way?&rdquo;</li>
        </ul>

        <h2 id="local">On your own computer</h2>
        <p>Assistants that run on your machine can go further and make the link for you. This small tool encrypts there, the same way our page does. It needs <a href="https://nodejs.org" rel="noopener">Node 20 or newer</a> and Git.</p>
        <p>Claude Code:</p>
        <?= $cmd("claude mcp add --scope user burnslip-local -- $local mcp", 'the Claude Code command for the local tool') ?>

        <p>Codex:</p>
        <?= $cmd("codex mcp add burnslip-local -- $local mcp", 'the Codex command for the local tool') ?>

        <p>Then ask for something like &ldquo;create a database password and give me a one-time link for Sam.&rdquo; The password is made on your computer and never enters the chat. If someone sends you a link, the tool saves the secret to a private file and tells the assistant only where it is.</p>
        <p>It works without an assistant too. Run it, paste a secret and get a link:</p>
        <?= $cmd($local, 'the terminal command') ?>

        <p>It can&rsquo;t read your files unless you start it with a folder you choose, using <code>--allow-files</code>. <a href="https://github.com/Kevinchamplin/burnslip" rel="noopener">Read the code on GitHub</a>. It&rsquo;s open source under the MIT license.</p>

        <h2 id="sees">What the AI sees</h2>
        <div class="table-wrap"><table>
          <thead><tr><th scope="col"></th><th scope="col">Connector</th><th scope="col">On your computer</th></tr></thead>
          <tbody>
            <tr><th scope="row">The secret</th><td>Never</td><td>Not shown to it, unless you typed it in the chat</td></tr>
            <tr><th scope="row">The finished link</th><td>No, you copy it yourself</td><td>Yes, so it could open it</td></tr>
            <tr><th scope="row">Your files</th><td>Never</td><td>The tool sends one only from a folder you allow, and does not show it</td></tr>
          </tbody>
        </table></div>
        <p>An assistant on your computer runs with your access, so it can read what you can, including a secret saved to a file. The connector is the stricter choice: the secret goes from your browser to the reader&rsquo;s, and the assistant holds nothing that opens it.</p>
        <div class="callout"><p><strong>A link in a chat is still a live link.</strong> When the local tool puts one in your conversation, anyone who can read that chat could open it first. Send it on soon, and pick a short expiry.</p></div>

        <h2 id="trouble">If it isn&rsquo;t working</h2>
        <ul>
          <li><strong>The connector won&rsquo;t connect.</strong> Check that the address is exactly <code>https://burnslip.com/mcp</code>, and choose no sign-in if you&rsquo;re asked.</li>
          <li><strong>The assistant doesn&rsquo;t use it.</strong> Make sure the connector is turned on for that chat, then ask for BurnSlip by name.</li>
          <li><strong>A link says it&rsquo;s already gone.</strong> It was opened, or it expired. We can&rsquo;t bring it back, so ask for a new one. If the right person didn&rsquo;t open it, change that password.</li>
          <li><strong>Something else?</strong> <a href="https://champlinenterprises.com/contact" rel="noopener">Send us a message</a>, but never include the secret or its link.</li>
        </ul>

        <h2 id="faq">Fair questions</h2>
        <?php foreach ($faq as $q => $a): ?>
        <h3><?= htmlspecialchars($q) ?></h3>
        <p><?= htmlspecialchars($a) ?></p>
        <?php endforeach; ?>
      </article>
    </div>
  </main>
<?php ot_footer(); ?>
  <script src="/assets/copy.js?v=<?= OT_VERSION ?>"></script>
</body>
</html>
