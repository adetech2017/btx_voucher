<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'BTX Voucher')</title>
    <script src="//api.bitrix24.com/api/v1/"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #0866ff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
        }
        .btn:hover {
            background: #0653d3;
        }
        .voucher-form {
            margin: 20px 0;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
    </style>
    @yield('styles')
</head>
<body>
    <div class="container">
        @yield('content')
    </div>

    <script>
        // Bitrix24 API initialization
        BX24.init(function() {
            console.log('Bitrix24 API initialized');
            @yield('scripts-init')
        });

        // Common Bitrix24 functions
        function callBitrix24Method(method, params = {}) {
            return new Promise((resolve, reject) => {
                BX24.callMethod(method, params, function(result) {
                    if (result.error()) {
                        reject(result.error());
                    } else {
                        resolve(result.data());
                    }
                });
            });
        }

        function showNotification(message, type = 'info') {
            BX24.im.notify(message, {
                type: type
            });
        }

        function resizeWindow(width = 600, height = 400) {
            BX24.resizeWindow(width, height);
        }
    </script>
    @yield('scripts')
</body>
</html>