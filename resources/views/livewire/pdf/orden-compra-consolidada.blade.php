<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orden de Compra Consolidada</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            font-size: 10px;
            color: #333;
            margin-top: 100px; /* Espacio para el encabezado fijo */
        }
        .header {
            position: fixed;
            top: 10px;
            left: 0;
            right: 0;
            height: 70px;
            /* text-align: center; No es necesario con la tabla */
        }
        .header table {
            width: 100%;
            border-collapse: collapse;
        }
        .header td {
            vertical-align: top;
            padding: 0;
            border: none;
        }
        .header .col-1, .header .col-3 {
            width: 35%;
        }
        .header .col-2 {
            width: 30%;
            text-align: center;
        }
        .header h1 {
            color: #d33c5b; /* Color corporativo */
            margin: 0;
            font-size: 18px;
        }
        .header p {
            margin: 2px 0;
            font-size: 12px;
        }
        .footer {
            position: fixed; 
            bottom: -30px; 
            left: 0px; 
            right: 0px;
            height: 20px; 
            text-align: center;
            font-size: 9px;
        }
        .pagenum:before {
            content: counter(page);
        }
        .tienda-section {
            margin-bottom: 30px;
            /* page-break-inside: avoid; */ /* Permitir que el contenido de la sección se divida entre páginas */
            page-break-after: always; /* Fuerza un salto de página después de cada sección de tienda */
        }
        .tienda-header {
            background-color: #f2f2f2;
            padding: 8px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .tienda-header h2 {
            margin: 0;
            font-size: 14px;
        }
        .tienda-header p {
            margin: 0;
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }
        th {
            background-color: #e9e9e9;
            font-weight: bold;
        }
        thead {
            display: table-header-group; /* Clave para que el encabezado se repita en cada página */
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .total-row {
            font-weight: bold;
            background-color: #f9f9f9;
        }
        
        .gran-total {
            margin-top: 20px;
            padding: 10px;
            background-color: #333;
            color: white;
            text-align: right;
            font-size: 16px;
            font-weight: bold;
        }
        .tienda-section:last-of-type {
          page-break-after: auto; /* Evita el salto después de la última tienda */
   }
    </style>
</head>
<body>

    
    


    {{-- <div class="footer">
        Página <span class="pagenum"></span>
    </div> --}}

    <main>
        @foreach($ordenesAgrupadas as $tienda => $data)
         <div class="header">
            <table>
                <tr>
                    <td class="col-1">
                        {{-- SVG como imagen Base64 para mayor compatibilidad con DomPDF --}}
                        <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA4MzkuMTcgMTk0Ljk4Ij48ZGVmcz48c3R5bGU+LmNscy0xeyBmaWxsOiAjMDAwOyB9LmNscy0yeyBmaWxsOiAjZDMzYzViOyB9PC9zdHlsZT48L2RlZnM+PGc+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJtMTgxLjgsMTQ3LjM3Yy4xLDE1Ljg0LTEyLjQ5LDI4Ljc3LTI4LjE0LDI4Ljg3LTE1LjY0LC4xLTI4LjQtMTIuNjYtMjguNS0yOC41bC43My02LjY4LDQuNzEtNDMuMTdjLS4wOC0xMi43NSwxMC4wNi0yMy4xNCwyMi42NC0yMy4yMywxMi41OS0uMDgsMjIuODUsMTAuMTksMjIuOTMsMjIuOTNsNC45NCw0My41OC42OSw2LjJaIi8+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJtMzA2LjUxLDEyMS4wMmMtMS4yMy00OS40NS02Ni4wNi00OS40LTc3LjcyLTQ4Ljk2bC03LjEyLC4wNWMtOC43LC4wNi0xNS43MSw3LjI0LTE1LjY1LDE2LjA2bC40NCw2OS42MmMuMDYsOC44MSw3LjE1LDE1LjkxLDE1Ljg1LDE1Ljg1bDcuMTItLjA1Yy40LDAsLjc5LS4wMiwxLjE3LS4wNCw5LjYyLS4zNSw3NS4yLTQuNSw3NS45Mi01MC4zNi4wMy0uMzYuMDItLjczLC4wMi0xLjA5LDAtLjM2LDAtLjcyLS4wNC0xLjA5bS02MS42MiwxMS42OWwtLjEzLTIwLjM5YzAtMS40MywxLjI0LTIuNTcsMi42My0yLjM1LDcuMTQsMS4wOCwyMS40MiwxLjQ5LDIxLjQ5LDEyLjM4LjA3LDExLjU2LTE0LjIxLDExLjUtMjEuMzMsMTIuNjgtMS40LC4yMy0yLjY1LS44OS0yLjY2LTIuMzIiLz48cGF0aCBjbGFzcz0iY2xzLTEiIGQ9Im00OS41Nyw5MS4yNmMyLjUxLDIuNTgsNy4wOCwyLjU1LDkuNTYtLjA2bDkuMzktOS45Mi4xMy0uMTUsMi4xOS0yLjMyYzMuOTgtMy43LDkuMjgtNS45NSwxNS4xLTUuOTksMTIuNTMtLjA4LDIyLjc1LDEwLjEzLDIyLjgyLDIyLjguMDMsNC4xOS0uNDcsNi4wMS0yLjM2LDExLjM0LTcuMjQsMTkuNTQtMjEuNyw2Ny40NS01MS4yOSw2Ny42NGgtLjQ2Yy0yOS41OSwuMi00NC42Ni00Ny41Mi01Mi4xNC02Ni45N0MuNTQsMTAyLjMzLC4wMywxMDAuNTEsMCw5Ni4zMmMtLjA4LTEyLjY3LDEwLTIzLjAxLDIyLjUzLTIzLjA5LDUuODItLjA0LDExLjE1LDIuMTQsMTUuMTcsNS43OWwyLjIyLDIuMjkuMTMsLjE2LDkuNTEsOS43OSIvPjxwYXRoIGNsYXNzPSJjbHMtMiIgZD0ibTM5OS4zNywxNTguNDZjLTIuNjQtMi45OS03LjcyLTMuMTktMTAuNTktLjQzbC0xMC45MiwxMC41LS4xNSwuMTctMi41NSwyLjQ1YzQuNiwwMy45LTEwLjU5LDYuMTEtMTcuMDQsNS44NS0xMy44OS0uNTYtMjQuNjgtMTIuNDEtMjQuMTEtMjYuNDYuMTktNC42NCwuODMtNi42NCwzLjIxLTEyLjQ0LDkuMDQtMjEuMjgsMjcuNTYtNzMuNjIsNjAuMzctNzIuMjlsLjUxLC4wMmMyMi44LDEuMzMsNDcuMDEsNTQuOTksNTQuMjksNzYuOTQsMS45LDUuOTgsMi4zOCw4LjAyLDIuMTksMTIuNjYtLjU3LDE0LjA1LTEyLjI4LDI0Ljk4LTI2LjE4LDI0LjQyLTYuNDUtLjI2LTEyLjI0LTIuOTYtMTYuNTEtNy4yMWwtMi4zNC0yLjY1LS4xNC0uMTgtMTAuMDMtMTEuMzUiLz48cGF0aCBjbGFzcz0iY2xzLTIiIGQ9Im00MDAsMjQuNDFjNC4xMywxNi42Ny0zLjg1LDMzLjA3LTE3LjgzLDM2LjY0LTEzLjk4LDMuNTctMjguNjUtNy4wNi0zMi43OC0yMy43My00LjEzLTE2LjY3LDMuODUtMzMuMDcsMTcuODMtMzYuNjQsMTMuOTgtMy41NywyOC42NSw3LjA1LDMyLjc4LDIzLjcyIi8+PHBhdGggY2xhc3M9ImNscy0yIiBkPSJtMzQ2LjgsNDcuMmMxMS45OSwxMy4zNSwxMi42NCwzMi41MywxLjQ0LDQyLjg2LTExLjIsMTAuMzItMzAsNy44Ny00MS45OS01LjQ3LTExLjk5LTEzLjM1LTEyLjY0LTMyLjUzLTEuNDQtNDIuODYsMTEuMi0xMC4zMiwzMC03Ljg3LDQxLjk5LDUuNDciLz48cGF0aCBjbGFzcz0iY2xzLTIiIGQ9Im00MDguNDQsMjYuNzVjLTUuMzksMTUuMzkuNywzMS42MSwxMy41OSwzNi4yMywxMi44OSw0LjYyLDI3LjcxLTQuMTIsMzMuMS0xOS41MSw1LjM5LTE1LjM5LS42OS0zMS42MS0xMy41OS0zNi4yMy0xMi44OS00LjYyLTI3LjcyLDQuMTItMzMuMSwxOS41MSIvPjxwYXRoIGNsYXNzPSJjbHMtMiIgZD0ibTQ0OS42OSw2Mi4wNGMtMTAuNTUsOS43My0xMi41MSwyNC45Ni00LjM2LDM0LjAyLDguMTQsOS4wNiwyMy4zLDguNTIsMzMuODUtMS4yMSwxMC41NS05LjczLDEyLjUxLTI0Ljk2LDQuMzYtMzQuMDItOC4xNC05LjA2LTIzLjMtOC41Mi0zMy44NSwxLjIxIi8+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJtNDk1LjkyLDg5LjE0YzAtMy4zMi44Ni02LjEyLDIuNTktOC40LDEuNzEtMi4yOSw0LjI0LTMuNDEsNy41OC0zLjQxLDIuNDUsMCw0Ljg4LC44OSw3LjI5LDIuNjgsMi40LDEuNzksNC4wMywzLjczLDQuOSw1LjgxLDMuOC0yLjgzLDguMDMtNC45NiwxMi42NC02LjM4LDQuNjMtMS40MSw5LjA4LTIuMTIsMTMuMzktMi4xMiw2LjE2LDAsMTEuNzYsMS4xNywxNi44MSwzLjUsNS4wNSwyLjM1LDkuMzcsNS41NSwxMi45NCw5LjYxLDMuNTYsNC4wNiw2LjMzLDguODEsOC4zMSwxNC4yMiwxLjk3LDUuNDMsMi45NSwxMS4yMSwyLjk1LDE3LjM2cy0uOTgsMTEuOTUtMi45NSwxNy4zNmMtMS45OCw1LjQzLTQuNzUsMTAuMTYtOC4zMSwxNC4yNC0zLjU4LDQuMDYtNy44OSw3LjI2LTEyLjk0LDkuNjEtNS4wNSwyLjMzLTEwLjY0LDMuNS0xNi44MSwzLjUtLjk4LDAtMi4yMS0uMTUtMy43LS40Ny0xLjQ3LS4zLTIuODktLjY4LTQuMjQtMS4xLTEuMzUtLjQ0LTIuNjItLjk5LTMuNzktMS42Ny0xLjE3LS42OC0xLjk0LTEuMzgtMi4zMS0yLjEydjE2LjQzYzAsMi4zNS0uNDUsNC41Ni0xLjM4LDYuNjYtLjkyLDIuMDktMi4xNSwzLjkxLTMuNyw1LjQ0LTEuNTMsMS41My0zLjM1LDIuNzctNS40NCwzLjctMi4wOSwuOTItNC4zMSwxLjM4LTYuNjQsMS4zOHMtNC41Ny0uNDctNi42Ni0xLjM4Yy0yLjA5LS45My0zLjkxLTIuMTYtNS40NC0zLjctMS41NS0xLjUzLTIuNzgtMy4zNS0zLjctNS40NC0uOTMtMi4xMS0xLjM4LTQuMzItMS4zOC02LjY2di04OC42N1ptNTQuNjgsMzIuODhjMC0yLjgzLS45Mi01LjMyLTIuNzctNy40Ny0xLjg1LTIuMTYtNC4yLTMuMjMtNy4wMi0zLjIzcy01LjI1LDEuMDctNy4yLDMuMjNjLTEuOTksMi4xNS0yLjk2LDQuNjQtMi45Niw3LjQ3cy45OCw1LjM0LDIuOTYsNy40OWMxLjk1LDIuMTUsNC4zNiwzLjIzLDcuMiwzLjIzczUuMTctMS4wOCw3LjAyLTMuMjNjMS44NS0yLjE1LDIuNzctNC42NCwyLjc3LTcuNDkiLz48cGF0aCBjbGFzcz0iY2xzLTEiIGQ9Im02ODEuNTgsMTIwLjE2YzAsMS42MS0uMzcsMy4yMi0xLjExLDQuODEtLjc0LDEuNTktMS43OSwyLjk5LTMuMTQsNC4xNS0xLjM1LDEuMTctMi45MiwyLjE0LTQuNzEsMi44Ny0xLjc5LC43NC0zLjY3LDEuMTEtNS42NCwxLjExLTMuMzIsLjEyLTYuNDMsLjE1LTkuMzIsLjA5LTIuOS0uMDYtNS44LS4xMi04LjY5LS4yLTIuOS0uMDYtNS45MS0uMTItOS4wNS0uMTgtMy4xNC0uMDYtNi42My0uMDktMTAuNDMtLjA5LjYyLDEuNjEsMS40NywyLjc0LDIuNTksMy40MSwxLjEuNjgsMi43MSwxLjAyLDQuOCwxLjAyLDEuMzUsMCwyLjU5LS4xNSwzLjctLjQ3LDEuMTEtLjMsMi4yNC0uNjUsMy40MS0xLjAxLDEuMTctLjM4LDIuNDEtLjcxLDMuNy0xLjAyLDEuMjktLjMsMi44LS40Nyw0LjUyLS40Nyw0LjE4LDAsNy44NSwxLjM3LDEwLjk5LDQuMDcsMy4xNCwyLjcxLDQuNzIsNi4xNSw0LjcyLDEwLjM0LDAsMi44Mi0uOSw1LjQ3LTIuNjksNy45NC0xLjc3LDIuNDYtMy45MSw0LjMxLTYuMzcsNS41NS0zLjA3LDEuNTktNi41OCwyLjc3LTEwLjUyLDMuNS0zLjk0LC43NC03Ljc2LDEuMTEtMTEuNDYsMS4xMS02LjE2LDAtMTEuOTUtMS4xNy0xNy4zNi0zLjUtNS40MS0yLjM1LTEwLjE2LTUuNTUtMTQuMjItOS42MS00LjA2LTQuMDctNy4yOC04LjgxLTkuNjEtMTQuMjQtMi4zNC01LjQxLTMuNTItMTEuMi0zLjUyLTE3LjM2czEuMTctMTEuOTQsMy41Mi0xNy4zNmMxLjMzLTUuNDEsNS41NS0xMC4xNiw5LjYxLTE0LjIyLDQuMDYtNC4wNiw4LjgxLTcuMjYsMTQuMjItOS42MSw1LjQxLTIuMzMsMTEuMi0zLjUsMTcuMzYtMy41czExLjk1LDEuMDcsMTcuMzYsMy4yM2M1LjQzLDIuMTUsMTAuMTYsNS4xNCwxNC4yMiw4Ljk2LDQuMDcsMy44Miw3LjI4LDguMzQsOS42MSwxMy41NywyLjM0LDUuMjMsMy41MiwxMC45MywzLjUyLDE3LjA4bS00NC43MS0xNC4yMmMtMS43MywwLTMuMjMsLjQ0LTQuNTIsMS4yOS0xLjI5LC44Ny0yLjEyLDEuOTctMi41LDMuMzJoMTQuMDRjLS4yNC0xLjM1LTEuMDgtMi40NS0yLjUtMy4zMi0xLjQxLS44Ni0yLjkyLTEuMjktNC41Mi0xLjI5Ii8+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJtNjgzLjQyLDk0LjEzYzAtNC45MywxLjY3LTguOTksNC45OS0xMi4xOSwzLjMyLTMuMiw3LjQ2LTQuODEsMTIuMzctNC44MS45OSwwLDEuNzMsLjA4LDIuMjIsLjJ2LTEwLjljMC00LjgxLDEuNjUtOC45LDQuOTktMTIuMywzLjMyLTMuMzgsNy40NC01LjA3LDEyLjM3LTUuMDcsMi4zMywwLDQuNTksLjQ1LDYuNzQsMS4zOCwyLjE2LC45Miw0LjAxLDIuMTUsNS41NSwzLjY4LDEuNTMsMS41NSwyLjc3LDMuNCwzLjcsNS41NS45MiwyLjE2LDEuMzgsNC40LDEuMzgsNi43NXYxMC45Yy41LS4xMiwxLjI5LS4yLDIuNDEtLjIsNC44LDAsOC44OCwxLjYxLDEyLjI4LDQuODEsMy4zOCwzLjIsNS4wOCw3LjI2LDUuMDgsMTIuMTlzLTEuNyw4Ljg0LTUuMDgsMTIuMWMtMy40LDMuMjYtNy40OSw0Ljg5LTEyLjI4LDQuODloLTIuNDF2MzguMjVjMCw0LjkzLTEuNyw5LjA1LTUuMDgsMTIuMzctMy4zOCwzLjMyLTcuNDksNC45OS0xMi4yOCw0Ljk5cy05LjA1LTEuNjctMTIuMzctNC45OWMtMy4zNC0zLjMyLTQuOTktNy40NC00Ljk5LTEyLjM3di0zOC4yNWgtMi4yMmMtNC45MiwwLTkuMDUtMS42Mi0xMi4zNy00Ljg5LTMuMzItMy4yNi00Ljk5LTcuMzEtNC45OS0xMi4xIi8+PHBhdGggY2xhc3M9ImNscy0xIiBkPSJtNzYxLjc0LDEzMi4zNmMxLjk3LTIuMjEsNC4wNi0zLjcxLDYuMjgtNC41MiwyLjIxLS44LDQuMjctMS4xOSw2LjE5LTEuMTlzMy42Mi4yMSw1LjE3LC42NWMxLjUzLC40MiwyLjY3LC44MywzLjQxLDEuMTksMS41OSwuNzUsMy4zNSwxLjk0LDUuMjYsMy42MSwxLjkxLDEuNjcsMy43OSwzLjI2LDUuNjQsNC43OSwxLjg1LDEuNTUsMy41NiwyLjcyLDUuMTcsMy41MiwxLjU5LC44LDIuODksLjcxLDMuODgtLjI3Ljc0LS43NSwuNTYtMS42NC0uNTYtMi42OS0xLjExLTEuMDQtMi4wOS0xLjgtMi45NC0yLjMtMy41OC0xLjk3LTYuNi0zLjU1LTkuMDctNC43Mi0yLjQ1LTEuMTYtNC42MS0yLjIxLTYuNDYtMy4xMy0xLjgzLS45My0zLjU5LTEuODItNS4yNi0yLjY5LTEuNjUtLjg2LTMuNTMtMi4wMy01LjY0LTMuNS00LjE4LTIuODMtNi44NS02LjkzLTguMDMtMTIuMjgtMS4xNy01LjM3LS4zNS0xMC45OSwyLjQ5LTE2LjkxLDIuNTktNS4yOSw2LjUtOS4zNSwxMS43My0xMi4xOSw1LjIzLTIuODMsMTIuNzItMy42MiwyMi40NS0yLjM5LDMuMi4zNiw3LjA1LDEuMjksMTEuNTUsMi43Nyw0LjQ5LDEuNDcsOC41OCwzLjQxLDEyLjI4LDUuODIsMy43LDIuNCw2LjU1LDUuMjksOC42LDguNjksMi4wMywzLjM4LDIuMjQsNy4yOSwuNjUsMTEuNzMtLjk5LDIuNzEtMi40NCw0Ljc0LTQuMzQsNi4wOS0xLjkxLDEuMzctNCwyLjE2LTYuMjgsMi40MS0yLjI4LC4yNS00LjU1LC4wNi02Ljg0LS41Ni0yLjI3LS42Mi00LjIxLTEuNTktNS44Mi0yLjk1LTIuMDktMS43My00LjAzLTMuNC01LjgyLTQuOTktMS43OS0xLjYxLTMuNTktMi40Ny01LjQ0LTIuNTktLjk5LS4xMi0xLjg1LC4xOC0yLjU4LC45MnMtLjM4LDEuNjEsMS4xLDIuNTljMy40NiwyLjEsNi40OSwzLjc5LDkuMTUsNS4wOCwyLjY1LDEuMjksNS40NCwyLjYyLDguNCwzLjk3LDQuMTgsMS44NSw3Ljk0LDQuMDEsMTEuMjYsNi40NiwzLjM0LDIuNDYsNi4wMSw1LjIyLDguMDQsOC4yMiwyLjAzLDMuMDIsMy4yNiw2LjI1LDMuNyw5LjcuNDIsMy40Ni0uMjksNy4xNi0yLjEzLDExLjA5LTEuNzEsMy42OC00LjEyLDYuNTgtNy4yLDguNjctMy4wOCwyLjExLTYuNCwzLjY0LTkuOTcsNC42MS0zLjU4LC45OS03LjI1LDEuNTgtMTEsMS43Ni0zLjc2LC4xOC03LjExLC4xNS0xMC4wNi0uMDktMy4zMi0uMjQtNi42Ni0uODYtOS45OC0xLjg1LTMuMzItLjk4LTYuNDMtMi4wOS05LjMyLTMuMzItMi45LTEuMjMtNS40Ni0yLjQ0LTcuNjctMy42MS0yLjIzLTEuMTYtMy44Mi0yLjEyLTQuODEtMi44Ni0xLjM1LS44Ni0yLjctMi4wOS00LjA2LTMuNy0xLjM1LTEuNTktMi40NC0zLjM4LTMuMjMtNS4zNS0uODEtMS45Ny0xLjExLTQuMTMtLjkzLTYuNDYuMi0yLjM1LDEuMi00Ljc1LDMuMDUtNy4yMiIvPjwvZz48L3N2Zz4=" style="width: 180px; height: auto;" alt="Logo">
                    </td>
                    <td class="col-2">
                        <h1><strong>GRUPO VIDAPETS</strong></h1>
                    </td>
                    <td class="col-3" style="text-align: right; font-size: 11px;">
                        <p><strong>N° de Control:</strong> {{ $data['numero_control'] }}</p>
                        <p><strong>Fecha:</strong> {{ now()->format('d/m/Y') }}</p>
                        <p><strong>Tienda:</strong>  {{ $tienda }}</p>
                        
                    </td>
                </tr>
            </table>
        </div>

      
            <div class="tienda-section">
                <div class="tienda-header">
                    <h2><strong>NOMBRE Y APELLIDO: </strong> {{ $proveedor->proveedor }}</h2>
                    <p><strong>C.I. o RIF:</strong> {{ $proveedor->rif }}</p>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>íTEM</th>
                            <th>CÓDIGO</th>
                            <th>DESCRIPCIÓN</th>
                            <th class="text-center">Uni</th>
                            <th class="text-right">COSTO UNIT.</th>
                            <th class="text-right">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['items'] as $item)
                            <tr>
                                <td> {{ $loop->iteration }}</td>
                                <td>{{ $item->cod_articulo }}</td>
                                <td>{{ $item->articulo->descripcion ?? 'N/A' }}</td>
                                <td class="text-center">{{ $item->reposicion }}</td>
                                <td class="text-right">{{ number_format($item->costo_unitario, 2, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($item->total_item, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="total-row" style="border-top: 1.5px solid #333;">
                            <td colspan="5" class="text-right">SUB-TOTAL:</td>
                            <td class="text-right">{{ number_format($data['total_tienda'], 2, ',', '.') }}</td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="5" class="text-right">TOTAL:</td>
                            <td class="text-right">{{ number_format($data['total_tienda'], 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
                <table class="min-w-full text-center divide-y divide-gray-200 dark:divide-gray-700 mt-12" style="margin-top: 50px; page-break-after: auto;">
                <thead class="bg-gray-100 justify-center dark:bg-gray-800">
                    <tr>
                        <th scope="col" class="p-2 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                          AUTORIZADO POR:
                        </th>

                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                           PAGADO POR:
                        </th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                          RECIBIDO POR:
                        </th>
                       
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700"  >
                       <tr class="min-h-[200px]">
    <td class="px-6 py-40 min-h-[200px] text-center whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 border-l border-r border-gray-300">
       <p class="hidden" style="opacity-0"></p>
       <p class="hidden" style="opacity-0"></p>
       <p class="hidden" style="opacity-0"></p>
       <p class="hidden" style="opacity-0"></p>
       <p class="hidden" style="opacity-0"></p>
    </td>
    <td class="px-6 py-40 min-h-[200px] whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 border-l border-r border-gray-300">
        <!-- contenido -->
    </td>
    <td class="px-6 py-40 min-h-[200px] whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 border-l border-r border-gray-300">
        <!-- contenido -->
    </td>
</tr>

                </tfoot>
            </table> 
            </div>
         
        @endforeach

        {{-- <div class="gran-total-section">
             {{-- @foreach($ordenesAgrupadas as $tienda => $data)
             <p><strong>Tienda:</strong>  {{ $tienda }}</p>
               <td class="text-right">{{ number_format($data['total_tienda'], 2, ',', '.') }}</td>
               @endforeach --}}
            {{-- <div class="gran-total">
                GRAN TOTAL: {{ number_format($granTotal, 2, ',', '.') }}
            </div>
        </div> --}}
    </main>

</body>
</html>
