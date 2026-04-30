<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensaje de Contacto</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .content {
            background-color: #ffffff;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
        }
        .field {
            margin-bottom: 15px;
        }
        .field-label {
            font-weight: bold;
            color: #495057;
            margin-bottom: 5px;
        }
        .field-value {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            border-left: 4px solid #997404;
        }
        .message-content {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            border-left: 4px solid #28a745;
            white-space: pre-wrap;
        }
        .footer {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            font-size: 12px;
            color: #6c757d;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1 style="color: #997404; margin: 0;">Nuevo Mensaje de Contacto</h1>
        <p style="margin: 10px 0 0 0; color: #6c757d;">Nallely Boutique</p>
    </div>

    <div class="content">
        <div class="field">
            <div class="field-label">Nombre:</div>
            <div class="field-value">{{ $firstName }}</div>
        </div>

        <div class="field">
            <div class="field-label">Apellido:</div>
            <div class="field-value">{{ $lastName }}</div>
        </div>

        <div class="field">
            <div class="field-label">Correo Electrónico:</div>
            <div class="field-value">{{ $email }}</div>
        </div>

        <div class="field">
            <div class="field-label">Asunto:</div>
            <div class="field-value">{{ $subject }}</div>
        </div>

        <div class="field">
            <div class="field-label">Mensaje:</div>
            <div class="message-content">{{ $messageContent }}</div>
        </div>
    </div>

    <div class="footer">
        <p>Este mensaje fue enviado desde el formulario de contacto de Nallely Boutique.</p>
        <p>Fecha: {{ date('d/m/Y H:i:s') }}</p>
    </div>
</body>
</html>