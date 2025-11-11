Public Class Form1
    Private Sub PressMeBtn_Click(sender As Object, e As EventArgs) Handles PressMeBtn.Click
        DisplayTextBox.TextAlign = HorizontalAlignment.Center
        DisplayTextBox.ForeColor = Color.OrangeRed
        DisplayTextBox.Text = "Hello Visual Basic 2022!!! Here I am!!"
    End Sub
End Class