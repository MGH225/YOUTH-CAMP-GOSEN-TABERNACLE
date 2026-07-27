const functions = require('firebase-functions');
const express = require('express');
const path = require('path');
const app = express();

app.use(express.static(path.join(__dirname, '..')));
app.get('*', (req, res) => {
  res.sendFile(path.join(__dirname, '..', 'index.php'));
});

exports.app = functions.https.onRequest(app);
