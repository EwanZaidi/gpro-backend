const express = require('express');
const cors = require('cors');
const sgMail = require('@sendgrid/mail');
require('dotenv').config();

const app = express();
const PORT = process.env.PORT || 3000;

sgMail.setApiKey(process.env.SENDGRID_API_KEY);

app.use(cors());
app.use(express.json());

app.post('/send-contact-email', async (req, res) => {
    const { firstName, lastName, email, phone, message } = req.body;

    const formattedMessage = message.replace(/\n/g, '<br />');

    const msg = {
        to: process.env.TO_EMAIL,
        from: process.env.FROM_EMAIL, // must be verified with SendGrid
        replyTo: form.email,          // this is where replies will go!
        templateId: process.env.SENDGRID_TEMPLATE_ID,
        dynamic_template_data: {
            firstName: form.firstName,
            lastName: form.lastName,
            email: form.email,
            phone: form.phone,
            message: formattedMessage,
        },
    };

    try {
        await sgMail.send(msg);
        res.status(200).json({ success: true });
    } catch (error) {
        const sgError = error.response?.body || error.message || error;
        console.error('SendGrid Error:', sgError);
        res.status(500).json({ success: false, error: sgError });
    }

});

app.listen(PORT, () => {
    console.log(`🚀 Server running on http://localhost:${PORT}`);
});
