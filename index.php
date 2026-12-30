
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My AI Chatbot</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <main class="chat-container">
        <header class="chat-header">
            <h1>My AI Assistant</h1>
            <p>Powered by Gemini</p>
        </header>

        <section class="chat-messages">
            <div class="message assistant">
                Hello! How can I help you today?
            </div>
        </section>

        <form class="chat-form" action="chat.php" method="POST">
            <input
                type="text"
                name="message"
                placeholder="Type your message..."
                required
            >

            <button type="submit">Send</button>
        </form>
    </main>

</body>
</html>
