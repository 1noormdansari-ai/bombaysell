<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>स्टॉक प्राइस चेक करें</title>
</head>
<body>
    <h2>🔍 स्टॉक प्राइस देखें (Yahoo Finance से)</h2>
    <form method="get" action="">
        <label>स्टॉक सिंबल: </label>
        <input type="text" name="symbol" placeholder="जैसे: ABB.NS, TCS.NS" required>
        <button type="submit">सर्च करें</button>
    </form>

    <?php
    if (isset($_GET['symbol'])) {
        $symbol = htmlspecialchars($_GET['symbol']);

        function getStockPrice($symbol) {
            $url = "https://query1.finance.yahoo.com/v7/finance/quote?symbols=$symbol";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
            $response = curl_exec($ch);
            curl_close($ch);

            if (!$response) {
                return "❌ डेटा नहीं मिला";
            }

            $data = json_decode($response, true);
            $price = $data['quoteResponse']['result'][0]['regularMarketPrice'] ?? null;
            if ($price !== null) {
                return "📈 <strong>$symbol</strong> का प्राइस है: ₹ <strong>$price</strong>";
            } else {
                return "⚠️ स्टॉक प्राइस नहीं मिला। सिंबल चेक करें।";
            }
        }

        echo "<p>" . getStockPrice($symbol) . "</p>";
    }
    ?>
</body>
</html>