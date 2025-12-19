const form = document.querySelector('form')

form.addEventListener('submit', async e => {
  e.preventDefault()

  const username = form.querySelector('[name="username"]').value
  const password = form.querySelector('[name="password"]').value

  const res = await fetch('/api/login.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ username, password })
  })

  const data = await res.json()

  if (data.success) {
    window.location.href = '/dashboard.php'
  } else {
    alert(data.error)
  }
})
