const express = require('express');
const fetch = (...args) => import('node-fetch').then(({default: fetch}) => fetch(...args));
const cors = require('cors');
const app = express();
const PORT = 3000;

app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

const apikey = '5eee54c8-b408-4665-a13f-6d5ab660fa89';

app.post('/generate-image', async (req, res) => {
  const { text } = req.body;

  try {
    const response = await fetch('https://api.deepai.org/api/Text2img', {
      method: 'POST',
      headers: {
        'api-key': apikey,
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: `text=${encodeURIComponent(text)}`,
    });

    const data = await response.json();

    // Log full response
    console.log('Status:', response.status);
    console.log('DeepAI Response:', data);

    // Send data to frontend
    if (response.ok) {
      res.json(data);
    } else {
      res.status(response.status).json(data); // forward actual DeepAI error
    }

  } catch (err) {
    console.error('Server error:', err);
    res.status(500).json({ error: 'Internal server error.' });
  }
});

app.listen(PORT, () => console.log(`Server running on http://localhost:${PORT}`));
